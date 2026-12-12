<?php

namespace App\Filament\Admin\Resources\TournamentPayouts;

use App\Exceptions\TournamentException;
use App\Filament\Admin\Resources\TournamentPayouts\Pages\ListTournamentPayouts;
use App\Filament\Admin\Resources\Tournaments\TournamentResource;
use App\Models\TournamentPayout;
use App\Services\TournamentPayoutService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Pencairan dana turnamen ke venue & penyelenggara setelah turnamen selesai. */
class TournamentPayoutResource extends Resource
{
    protected static ?string $model = TournamentPayout::class;

    protected static ?string $slug = 'pencairan-turnamen';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Turnamen';

    protected static ?string $navigationLabel = 'Pencairan turnamen';

    protected static ?string $modelLabel = 'pencairan';

    protected static ?string $pluralModelLabel = 'pencairan turnamen';

    protected static ?int $navigationSort = 53;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = TournamentPayout::where('status', TournamentPayout::PENDING)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum ditransfer';
    }

    public static function markTransferredAction(): Action
    {
        return Action::make('markTransferred')
            ->label('Tandai ditransfer')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (TournamentPayout $record) => ! $record->isTransferred())
            ->modalHeading(fn (TournamentPayout $record) => 'Transfer ke '.$record->recipientName())
            ->modalDescription(fn (TournamentPayout $record) => 'Transfer '.Money::rupiah($record->amount).' ke '
                .($record->bankLabel() ?? 'rekening yang belum diisi')
                .', lalu unggah bukti transfernya. Penerima dikabari lewat WA.')
            ->schema([
                FileUpload::make('proof_path')->label('Bukti transfer')->image()->required()
                    ->disk(TournamentPayout::PROOF_DISK)->directory('tournament-payout-proofs')->visibility('private')->maxSize(5120),
                TextInput::make('note')->label('Catatan (opsional)')->maxLength(200),
            ])
            ->modalSubmitActionLabel('Simpan')
            ->action(function (TournamentPayout $record, array $data, TournamentPayoutService $service): void {
                try {
                    $service->markTransferred($record, auth()->user(), $data['proof_path'], $data['note'] ?? null);
                    Notification::make()->title('Pencairan ditandai sudah ditransfer')->success()->send();
                } catch (TournamentException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tournament', 'venue', 'organizer']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tournament.title')->label('Turnamen')->searchable()->weight('semibold')->wrap()
                    ->description(fn (TournamentPayout $r) => 'Selesai '.$r->tournament->finished_at?->translatedFormat('j M Y'))
                    ->url(fn (TournamentPayout $r) => TournamentResource::getUrl('view', ['record' => $r->tournament])),
                TextColumn::make('recipient')->label('Penerima')->wrap()
                    ->formatStateUsing(fn (TournamentPayout $r) => $r->recipientName())
                    ->description(fn (TournamentPayout $r) => $r->recipientLabel().' · '.($r->bankLabel() ?? 'Rekening belum diisi')),
                TextColumn::make('amount')->label('Jumlah')->weight('bold')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (TournamentPayout $r) => $r->isTransferred() ? 'Sudah ditransfer' : 'Menunggu transfer')
                    ->color(fn (TournamentPayout $r) => $r->isTransferred() ? 'success' : 'warning')
                    ->description(fn (TournamentPayout $r) => $r->transferred_at?->format('d M Y H:i')),
            ])
            ->filters([
                SelectFilter::make('recipient')->label('Penerima')->options([TournamentPayout::TO_VENUE => 'Venue', TournamentPayout::TO_ORGANIZER => 'Penyelenggara']),
            ])
            ->recordActions([
                self::markTransferredAction()->button()->size('sm'),
                Action::make('proof')->label('Bukti')->icon('heroicon-o-photo')->color('gray')->iconButton()
                    ->visible(fn (TournamentPayout $r) => $r->proof_path !== null)
                    ->url(fn (TournamentPayout $r) => $r->proofUrl(), shouldOpenInNewTab: true),
            ])
            ->emptyStateHeading('Belum ada pencairan')
            ->emptyStateDescription('Pencairan dibuat otomatis saat panitia menyelesaikan turnamen.');
    }

    public static function getPages(): array
    {
        return ['index' => ListTournamentPayouts::route('/')];
    }
}
