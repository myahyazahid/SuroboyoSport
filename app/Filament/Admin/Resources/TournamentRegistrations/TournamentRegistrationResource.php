<?php

namespace App\Filament\Admin\Resources\TournamentRegistrations;

use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Exceptions\TournamentException;
use App\Filament\Admin\Resources\Bookings\VerificationActions;
use App\Filament\Admin\Resources\TournamentRegistrations\Pages\ListTournamentRegistrations;
use App\Models\TournamentRegistration;
use App\Services\TournamentPayoutService;
use App\Services\TournamentRegistrationService;
use App\Support\Money;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** Pembayaran pendaftaran turnamen: antrean verifikasi bukti transfer + daftar semua pendaftar. */
class TournamentRegistrationResource extends Resource
{
    protected static ?string $model = TournamentRegistration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Turnamen';

    protected static ?string $navigationLabel = 'Pendaftaran';

    protected static ?string $modelLabel = 'pendaftaran turnamen';

    protected static ?string $pluralModelLabel = 'pendaftaran turnamen';

    protected static ?string $slug = 'pendaftaran-turnamen';

    protected static ?int $navigationSort = 52;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tournament', 'payment']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable()->copyable(),
                TextColumn::make('team_name')->label('Peserta')->searchable()->weight('semibold')
                    ->description(fn (TournamentRegistration $r) => $r->captain_name.' · '.Phone::display($r->captain_phone)),
                TextColumn::make('tournament.title')->label('Turnamen')->wrap()->searchable(),
                TextColumn::make('payment.amount')->label('Nominal')->formatStateUsing(fn ($state) => Money::rupiah($state))
                    ->description(fn (TournamentRegistration $r) => $r->payment ? ($r->payment->method === PaymentMethod::Gateway ? 'QRIS otomatis' : 'Transfer · kode '.$r->payment->unique_code) : null),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (RegistrationStatus $state) => $state->label())
                    ->color(fn (RegistrationStatus $state) => $state->color()),
                TextColumn::make('created_at')->label('Daftar')->dateTime('d M H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(RegistrationStatus::options()),
                SelectFilter::make('tournament_id')->label('Turnamen')->relationship('tournament', 'title')->searchable(),
            ])
            ->recordActions([self::approveAction(), self::rejectAction(), self::refundAction()])
            ->emptyStateHeading('Belum ada pendaftaran');
    }

    public static function approveAction(): Action
    {
        return Action::make('approvePayment')
            ->label('Approve')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (TournamentRegistration $r) => $r->status === RegistrationStatus::AwaitingVerification)
            ->modalHeading(fn (TournamentRegistration $r) => "Approve pembayaran {$r->code}?")
            ->modalDescription(fn (TournamentRegistration $r) => 'Pastikan mutasi rekening menunjukkan transfer sebesar '.Money::rupiah($r->payment?->amount).'.')
            ->modalContent(fn (TournamentRegistration $r) => $r->payment?->proofUrl()
                ? new HtmlString('<a href="'.e($r->payment->proofUrl()).'" target="_blank" rel="noopener"><img src="'.e($r->payment->proofUrl()).'" alt="Bukti transfer" style="max-height:360px;border-radius:12px;margin:auto"></a>')
                : null)
            ->modalSubmitActionLabel('Ya, sudah masuk')
            ->action(function (TournamentRegistration $r, TournamentRegistrationService $service): void {
                try {
                    $service->approvePayment($r, auth()->user());
                    Notification::make()->title("Pendaftaran {$r->code} lunas")->success()->send();
                } catch (TournamentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('rejectPayment')
            ->label('Tolak')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->visible(fn (TournamentRegistration $r) => $r->status === RegistrationStatus::AwaitingVerification)
            ->schema([
                Select::make('reason')->label('Alasan')->options(array_combine(VerificationActions::REJECT_REASONS, VerificationActions::REJECT_REASONS))->required(),
                Textarea::make('detail')->label('Catatan tambahan (opsional)')->rows(2),
            ])
            ->action(function (TournamentRegistration $r, array $data, TournamentRegistrationService $service): void {
                try {
                    $service->rejectPayment($r, auth()->user(), trim($data['reason'].'. '.($data['detail'] ?? ''), '. '));
                    Notification::make()->title("Pembayaran {$r->code} ditolak")->success()->send();
                } catch (TournamentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function refundAction(): Action
    {
        return Action::make('markRefunded')
            ->label('Tandai sudah direfund')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->visible(fn (TournamentRegistration $r) => $r->isAwaitingRefund())
            ->modalHeading(fn (TournamentRegistration $r) => "Refund {$r->code}")
            ->modalDescription(fn (TournamentRegistration $r) => 'Transfer kembali ke '.$r->captain_name.' ('.Phone::display($r->captain_phone).'). Tanyakan rekening tujuan lewat WA, lalu catat di sini.')
            ->fillForm(fn (TournamentRegistration $r) => ['amount' => $r->refundableAmount()])
            ->schema([
                TextInput::make('amount')->label('Nominal refund')->prefix('Rp')->numeric()->integer()->minValue(1)->required(),
                TextInput::make('note')->label('Catatan (mis. ke BCA 123… a.n. …)')->maxLength(200),
            ])
            ->action(function (TournamentRegistration $r, array $data, TournamentPayoutService $service): void {
                try {
                    $service->markRefunded($r, auth()->user(), (int) $data['amount'], $data['note'] ?? null);
                    Notification::make()->title("Refund {$r->code} dicatat")->success()->send();
                } catch (TournamentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getNavigationBadge(): ?string
    {
        $count = TournamentRegistration::where('status', RegistrationStatus::AwaitingVerification)->count()
            + TournamentRegistration::awaitingRefund()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Bukti transfer menunggu dicek / refund belum diproses';
    }

    public static function getPages(): array
    {
        return ['index' => ListTournamentRegistrations::route('/')];
    }
}
