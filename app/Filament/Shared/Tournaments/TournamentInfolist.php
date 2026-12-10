<?php

namespace App\Filament\Shared\Tournaments;

use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Models\TournamentPayout;
use App\Services\TournamentPayoutService;
use App\Support\Money;
use App\Support\Phone;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Halaman detail turnamen yang sama di ketiga panel. */
class TournamentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Status')
                    ->columnSpan(['lg' => 2])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')->label('Status')->badge()
                            ->formatStateUsing(fn (TournamentStatus $state) => $state->label())
                            ->color(fn (TournamentStatus $state) => $state->color()),
                        TextEntry::make('organizer')->label('Penyelenggara')
                            ->state(fn (Tournament $record) => $record->isVenueRun() ? $record->venue->name.' (venue)' : $record->organizer?->name)
                            ->helperText(fn (Tournament $record) => $record->organizer ? Phone::display($record->organizer->phone) : null),
                        TextEntry::make('rejection_note')->label('Alasan ditolak')->color('danger')->columnSpanFull()
                            ->visible(fn (Tournament $record) => $record->status === TournamentStatus::Rejected && filled($record->rejection_note)),
                        TextEntry::make('cancel_reason')->label('Alasan batal')->columnSpanFull()
                            ->visible(fn (Tournament $record) => $record->status === TournamentStatus::Cancelled),
                        TextEntry::make('venue_rent')->label('Sewa lapangan (dari venue)')
                            ->formatStateUsing(fn ($state) => Money::rupiah($state))
                            ->visible(fn (Tournament $record) => ! $record->isVenueRun() && $record->venue_responded_at && $record->status !== TournamentStatus::Rejected),
                        TextEntry::make('venue_note')->label('Catatan venue')
                            ->visible(fn (Tournament $record) => filled($record->venue_note)),
                    ]),
                Section::make('Poster')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        ImageEntry::make('poster_path')->hiddenLabel()->disk('public')->imageHeight(220)
                            ->placeholder('Belum ada poster'),
                    ]),
            ]),
            Section::make('Ringkasan dana')
                ->description(fn (Tournament $record) => $record->status === TournamentStatus::Finished
                    ? 'Dicairkan admin setelah turnamen selesai, ke rekening yang terdaftar.'
                    : 'Perkiraan dari peserta yang sudah lunas. Dana ditahan sampai turnamen selesai.')
                ->columns(['default' => 2, 'md' => 4])
                ->columnSpanFull()
                ->visible(fn (Tournament $record) => $record->isPublic() && $record->entry_fee > 0)
                ->schema(fn (Tournament $record) => self::moneyEntries($record)),
            Section::make('Info turnamen')
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('title')->label('Nama')->weight('bold')->columnSpan(['md' => 2]),
                    TextEntry::make('sport')->label('Cabang')->formatStateUsing(fn ($state) => $state->label()),
                    TextEntry::make('participant')->label('Peserta')->state(fn (Tournament $record) => $record->participantLabel()),
                    TextEntry::make('max_participants')->label('Kuota')
                        ->formatStateUsing(fn ($state, Tournament $record) => $state.' '.$record->participant_type->unit()),
                    TextEntry::make('format')->label('Format')->state(fn (Tournament $record) => $record->formatLabel()),
                    TextEntry::make('entry_fee')->label('Biaya daftar')->formatStateUsing(fn ($state) => $state ? Money::rupiah($state) : 'Gratis'),
                    TextEntry::make('commission_percent')->label('Komisi platform')->suffix('%'),
                    TextEntry::make('registration_closes_on')->label('Pendaftaran ditutup')->date('d M Y'),
                    TextEntry::make('manual_approval')->label('Persetujuan peserta')
                        ->formatStateUsing(fn ($state) => $state ? 'Manual oleh penyelenggara' : 'Otomatis setelah lunas'),
                    TextEntry::make('description')->label('Deskripsi')->placeholder('-')->columnSpanFull(),
                    TextEntry::make('prize')->label('Hadiah')->placeholder('-')
                        ->formatStateUsing(fn (?string $state) => nl2br(e((string) $state)))->html(),
                    TextEntry::make('rules')->label('Aturan')->placeholder('-')->columnSpan(['md' => 2])
                        ->formatStateUsing(fn (?string $state) => nl2br(e((string) $state)))->html(),
                ]),
            Section::make('Tempat & jadwal')
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('venue.name')->label('Venue')
                        ->helperText(fn (Tournament $record) => $record->venue?->address),
                    TextEntry::make('courts')->label('Lapangan')
                        ->state(fn (Tournament $record) => $record->courts()->pluck('name')->implode(', ')),
                    TextEntry::make('dates')->label('Tanggal')->state(fn (Tournament $record) => $record->dateLabel()),
                    TextEntry::make('schedule_rows')->label('Jam pemakaian')->columnSpanFull()
                        ->state(fn (Tournament $record) => $record->scheduleLabel()),
                ]),
        ]);
    }

    /** @return list<TextEntry> */
    private static function moneyEntries(Tournament $record): array
    {
        $s = app(TournamentPayoutService::class)->summary($record);
        $payouts = $record->payouts()->get()->keyBy('recipient');
        $status = fn (string $recipient) => match (true) {
            ! $payouts->has($recipient) => $record->status === TournamentStatus::Finished ? null : 'Cair setelah turnamen selesai',
            $payouts[$recipient]->isTransferred() => 'Ditransfer '.$payouts[$recipient]->transferred_at->format('d M Y'),
            default => 'Menunggu transfer admin',
        };

        return array_values(array_filter([
            TextEntry::make('money_gross')->label('Biaya daftar terkumpul')->state(Money::rupiah($s['gross']))
                ->helperText($s['participants'].' peserta lunas'),
            TextEntry::make('money_commission')->label('Komisi platform ('.$record->commission_percent.'%)')->state('− '.Money::rupiah($s['commission'])),
            TextEntry::make('money_venue')->label($record->isVenueRun() ? 'Diterima venue' : 'Sewa lapangan ke venue')
                ->state(Money::rupiah($s['venue_amount']))->weight($record->isVenueRun() ? 'bold' : null)
                ->helperText($status(TournamentPayout::TO_VENUE))
                ->color($s['shortfall'] > 0 ? 'warning' : null),
            $record->isVenueRun() ? null : TextEntry::make('money_organizer')->label('Bagian penyelenggara')
                ->state(Money::rupiah($s['organizer_amount']))->weight('bold')
                ->helperText($s['shortfall'] > 0
                    ? 'Biaya daftar belum menutup sewa (kurang '.Money::rupiah($s['shortfall']).').'
                    : $status(TournamentPayout::TO_ORGANIZER)),
        ]));
    }
}
