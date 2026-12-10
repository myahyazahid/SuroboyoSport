<?php

namespace App\Filament\Shared\Tournaments;

use App\Enums\RegistrationStatus;
use App\Exceptions\TournamentException;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Services\TournamentRegistrationService;
use App\Support\CsvExport;
use App\Support\Money;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Tabel "Peserta" di halaman detail turnamen (panitia EO, mitra, admin). */
class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Peserta';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Tournament && ($ownerRecord->isPublic() || $ownerRecord->status->value === 'cancelled');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->whereNotIn('status', [RegistrationStatus::Cancelled, RegistrationStatus::Expired]))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('team_name')->label('Peserta')->weight('semibold')->searchable()
                    ->description(fn (TournamentRegistration $r) => count($r->memberNames()) > 1 ? implode(', ', $r->memberNames()) : null)
                    ->wrap(),
                TextColumn::make('captain_name')->label('Kapten')
                    ->description(fn (TournamentRegistration $r) => Phone::display($r->captain_phone))
                    ->url(fn (TournamentRegistration $r) => "https://wa.me/{$r->captain_phone}", shouldOpenInNewTab: true),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (RegistrationStatus $state) => $state->label())
                    ->color(fn (RegistrationStatus $state) => $state->color()),
                TextColumn::make('entry_fee')->label('Biaya')->formatStateUsing(fn ($state) => $state ? Money::rupiah($state) : 'Gratis')->toggleable(),
                TextColumn::make('paid_at')->label('Lunas')->dateTime('d M H:i')->placeholder('-')->toggleable(),
                TextColumn::make('note')->label('Catatan')->placeholder('-')->wrap()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(RegistrationStatus::options()),
            ])
            ->headerActions([
                Action::make('export')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                    ->action(fn () => $this->exportCsv()),
            ])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (TournamentRegistration $r) => $r->status === RegistrationStatus::AwaitingApproval)
                    ->requiresConfirmation()
                    ->modalHeading(fn (TournamentRegistration $r) => "Setujui {$r->team_name}?")
                    ->action(fn (TournamentRegistration $r) => $this->run(fn (TournamentRegistrationService $s) => $s->approve(auth()->user(), $r), "{$r->team_name} disetujui")),
                Action::make('decline')->label('Tolak')->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn (TournamentRegistration $r) => in_array($r->status, [RegistrationStatus::AwaitingApproval, RegistrationStatus::Confirmed], true))
                    ->modalHeading(fn (TournamentRegistration $r) => "Tolak {$r->team_name}?")
                    ->modalDescription(fn (TournamentRegistration $r) => $r->total > 0 && $r->paid_at
                        ? 'Uang pendaftaran '.Money::rupiah($r->total).' akan dikembalikan penuh oleh admin.'
                        : null)
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->rows(2)->maxLength(250)])
                    ->action(fn (TournamentRegistration $r, array $data) => $this->run(fn (TournamentRegistrationService $s) => $s->decline(auth()->user(), $r, $data['reason']), "{$r->team_name} ditolak")),
            ])
            ->emptyStateHeading('Belum ada pendaftar');
    }

    private function run(callable $fn, string $success): void
    {
        try {
            $fn(app(TournamentRegistrationService::class));
            Notification::make()->title($success)->success()->send();
        } catch (TournamentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    private function exportCsv()
    {
        /** @var Tournament $t */
        $t = $this->getOwnerRecord();
        $rows = $t->registrations()->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::AwaitingApproval])->orderBy('id')->get()
            ->map(fn (TournamentRegistration $r) => [
                $r->code, $r->team_name, $r->captain_name, Phone::display($r->captain_phone), implode(', ', $r->memberNames()),
                $r->status->label(), $r->entry_fee, $r->paid_at?->format('Y-m-d H:i'), $r->note,
            ]);

        return CsvExport::download('peserta-'.$t->slug.'.csv', ['Kode', 'Peserta', 'Kapten', 'WhatsApp', 'Pemain', 'Status', 'Biaya', 'Lunas', 'Catatan'], $rows);
    }
}
