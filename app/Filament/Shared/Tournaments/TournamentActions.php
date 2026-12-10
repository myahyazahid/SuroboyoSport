<?php

namespace App\Filament\Shared\Tournaments;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\TournamentException;
use App\Models\Tournament;
use App\Services\TournamentService;
use App\Support\Money;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/** Tombol alur persetujuan turnamen untuk tabel & halaman detail di ketiga panel. */
class TournamentActions
{
    /** Penyelenggara (EO / venue) mengajukan draf. */
    public static function submit(): Action
    {
        return Action::make('submit')
            ->label('Ajukan')
            ->icon('heroicon-o-paper-airplane')
            ->color('primary')
            ->visible(fn (Tournament $record) => $record->status->isEditable())
            ->requiresConfirmation()
            ->modalHeading(fn (Tournament $record) => "Ajukan {$record->title}?")
            ->modalDescription(fn (Tournament $record) => $record->isVenueRun()
                ? 'Lapangan di jadwal turnamen langsung ditutup, lalu admin mengecek sebelum turnamen tayang.'
                : "{$record->venue->name} akan diminta persetujuan dan memasang harga sewa lapangan, lalu admin mengecek sebelum turnamen tayang.")
            ->modalSubmitActionLabel('Ya, ajukan')
            ->action(fn (Tournament $record) => self::run(
                fn (TournamentService $s) => $s->submit(auth()->user(), $record),
                $record->isVenueRun() ? 'Turnamen diajukan ke admin' : 'Turnamen diajukan ke venue',
            ));
    }

    public static function cancel(bool $asAdmin = false): Action
    {
        return Action::make('cancel')
            ->label($asAdmin ? 'Batalkan turnamen' : 'Batalkan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Tournament $record) => $asAdmin
                ? ! in_array($record->status, [TournamentStatus::Finished, TournamentStatus::Cancelled], true)
                : in_array($record->status, [TournamentStatus::Draft, TournamentStatus::AwaitingVenue, TournamentStatus::AwaitingApproval, TournamentStatus::Rejected], true))
            ->modalHeading(fn (Tournament $record) => "Batalkan {$record->title}?")
            ->modalDescription(function (Tournament $record) {
                $paid = $record->registrations()->whereNotNull('paid_at')->where('total', '>', 0)
                    ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::AwaitingApproval])->count();

                return 'Lapangan yang sudah ditutup akan dibuka lagi. Tindakan ini tidak bisa diurungkan.'
                    .($paid ? " {$paid} peserta yang sudah bayar masuk antrean refund penuh dan dikabari lewat WA." : '');
            })
            ->schema([
                Textarea::make('reason')->label('Alasan')->required()->rows(2)->maxLength(250),
            ])
            ->modalSubmitActionLabel('Batalkan turnamen')
            ->action(fn (Tournament $record, array $data) => self::run(
                fn (TournamentService $s) => $s->cancel(auth()->user(), $record, $data['reason']),
                'Turnamen dibatalkan',
            ));
    }

    /** Mitra menyetujui permintaan EO + memasang harga sewa. */
    public static function venueApprove(): Action
    {
        return Action::make('venueApprove')
            ->label('Setujui')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Tournament $record) => $record->status === TournamentStatus::AwaitingVenue)
            ->modalHeading(fn (Tournament $record) => "Setujui {$record->title}?")
            ->modalDescription(fn (Tournament $record) => $record->courts()->pluck('name')->implode(', ')
                .' akan ditutup di Jadwal pada '.$record->scheduleLabel().'.')
            ->schema([
                TextInput::make('rent')->label('Harga sewa lapangan untuk seluruh turnamen')->prefix('Rp')
                    ->numeric()->integer()->minValue(0)->required()
                    ->helperText('Dibayarkan ke venue dari uang pendaftaran saat pencairan setelah turnamen selesai.'),
                Textarea::make('note')->label('Catatan untuk penyelenggara')->rows(2)->maxLength(250)
                    ->placeholder('Contoh: panitia datang 1 jam sebelum mulai, parkir di belakang.'),
            ])
            ->modalSubmitActionLabel('Setujui & tutup lapangan')
            ->action(fn (Tournament $record, array $data) => self::run(
                fn (TournamentService $s) => $s->venueApprove(auth()->user(), $record, (int) $data['rent'], $data['note'] ?? null),
                'Disetujui. Lapangan sudah ditutup di Jadwal.',
            ));
    }

    public static function venueReject(): Action
    {
        return self::rejectAction('venueReject', TournamentStatus::AwaitingVenue,
            fn (TournamentService $s, Tournament $record, string $reason) => $s->venueReject(auth()->user(), $record, $reason),
            'Contoh: lapangan sudah dipakai acara lain di tanggal itu.');
    }

    /** Admin menayangkan turnamen. */
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Tayangkan')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Tournament $record) => $record->status === TournamentStatus::AwaitingApproval)
            ->requiresConfirmation()
            ->modalHeading(fn (Tournament $record) => "Tayangkan {$record->title}?")
            ->modalDescription(fn (Tournament $record) => 'Turnamen tampil di aplikasi pemain dan pendaftaran dibuka sampai '
                .$record->registration_closes_on->translatedFormat('d M Y').'. Biaya daftar '
                .($record->entry_fee ? Money::rupiah($record->entry_fee) : 'gratis').'.')
            ->modalSubmitActionLabel('Ya, tayangkan')
            ->action(fn (Tournament $record) => self::run(
                fn (TournamentService $s) => $s->approve(auth()->user(), $record),
                'Turnamen sudah tayang',
            ));
    }

    public static function reject(): Action
    {
        return self::rejectAction('reject', [TournamentStatus::AwaitingVenue, TournamentStatus::AwaitingApproval],
            fn (TournamentService $s, Tournament $record, string $reason) => $s->reject(auth()->user(), $record, $reason),
            'Contoh: poster memuat konten yang tidak pantas, mohon diganti.');
    }

    public static function toggleFeatured(): Action
    {
        return Action::make('toggleFeatured')
            ->label(fn (Tournament $record) => $record->is_featured ? 'Lepas unggulan' : 'Jadikan unggulan')
            ->icon(fn (Tournament $record) => $record->is_featured ? 'heroicon-s-star' : 'heroicon-o-star')
            ->color('warning')
            ->visible(fn (Tournament $record) => in_array($record->status, [TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true))
            ->action(function (Tournament $record): void {
                $record->update(['is_featured' => ! $record->is_featured]);
                Notification::make()->title($record->is_featured ? 'Ditandai unggulan' : 'Unggulan dilepas')->success()->send();
            });
    }

    /**
     * @param  TournamentStatus|list<TournamentStatus>  $status
     * @param  Closure(TournamentService, Tournament, string): mixed  $callback
     */
    private static function rejectAction(string $name, TournamentStatus|array $status, Closure $callback, string $placeholder): Action
    {
        $statuses = is_array($status) ? $status : [$status];

        return Action::make($name)
            ->label('Tolak')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->visible(fn (Tournament $record) => in_array($record->status, $statuses, true))
            ->modalHeading(fn (Tournament $record) => "Tolak {$record->title}?")
            ->modalDescription('Penyelenggara bisa memperbaiki lalu mengajukan lagi.')
            ->schema([
                Textarea::make('reason')->label('Alasan')->required()->rows(2)->maxLength(250)->placeholder($placeholder),
            ])
            ->modalSubmitActionLabel('Tolak')
            ->action(fn (Tournament $record, array $data) => self::run(
                fn (TournamentService $s) => $callback($s, $record, $data['reason']),
                'Turnamen ditolak',
            ));
    }

    /** @param Closure(TournamentService): mixed $callback */
    private static function run(Closure $callback, string $success): void
    {
        try {
            $callback(app(TournamentService::class));
            Notification::make()->title($success)->success()->send();
        } catch (TournamentException $e) {
            Notification::make()->title('Belum bisa diproses')->body($e->getMessage())->danger()->persistent()->send();
        }
    }
}
