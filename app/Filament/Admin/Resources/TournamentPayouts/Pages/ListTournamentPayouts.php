<?php

namespace App\Filament\Admin\Resources\TournamentPayouts\Pages;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Filament\Admin\Resources\TournamentPayouts\TournamentPayoutResource;
use App\Models\Tournament;
use App\Models\TournamentPayout;
use App\Services\TournamentPayoutService;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListTournamentPayouts extends ListRecords
{
    protected static string $resource = TournamentPayoutResource::class;

    public function getSubheading(): ?string
    {
        return 'Biaya daftar ditahan sampai turnamen selesai. Komisi platform dipotong, sewa lapangan ke venue, sisanya ke penyelenggara.';
    }

    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Menunggu transfer')
                ->modifyQueryUsing(fn ($query) => $query->where('status', TournamentPayout::PENDING))
                ->badge(TournamentPayout::where('status', TournamentPayout::PENDING)->count() ?: null),
            'done' => Tab::make('Sudah ditransfer')
                ->modifyQueryUsing(fn ($query) => $query->where('status', TournamentPayout::TRANSFERRED)),
            'all' => Tab::make('Semua'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('report')->label('Laporan keuangan turnamen (CSV)')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(function (TournamentPayoutService $service) {
                    $rows = Tournament::with(['venue', 'organizer', 'payouts'])
                        ->whereIn('status', [TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing, TournamentStatus::Finished, TournamentStatus::Cancelled])
                        ->orderByDesc('starts_on')->get()
                        ->map(function (Tournament $t) use ($service) {
                            $s = $service->summary($t);
                            $refunds = $t->registrations()->where('status', RegistrationStatus::Refunded)->sum('refund_amount');
                            $paidOut = $t->payouts->where('status', TournamentPayout::TRANSFERRED)->sum('amount');

                            return [
                                $t->title, $t->venue->name, $t->organizerName(), $t->status->label(), $t->starts_on?->toDateString(),
                                $s['participants'], $s['gross'], $s['service_fees'], $s['commission'],
                                $s['venue_amount'], $s['organizer_amount'], $s['shortfall'], $refunds, $paidOut,
                            ];
                        });

                    return CsvExport::download('laporan-turnamen-'.now()->format('Ymd-His').'.csv', [
                        'Turnamen', 'Venue', 'Penyelenggara', 'Status', 'Mulai', 'Peserta lunas', 'Biaya daftar', 'Fee layanan',
                        'Komisi platform', 'Bagian venue', 'Bagian penyelenggara', 'Kurang sewa', 'Sudah direfund', 'Sudah dicairkan',
                    ], $rows);
                }),
            Action::make('export')->label('Ekspor pencairan CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => CsvExport::download(
                    'pencairan-turnamen-'.now()->format('Ymd-His').'.csv',
                    ['Turnamen', 'Penerima', 'Jenis', 'Bank', 'No. rekening', 'Atas nama', 'Jumlah', 'Status', 'Ditransfer', 'Catatan'],
                    $this->getFilteredSortedTableQuery()->with(['tournament', 'venue', 'organizer'])->lazy()->map(fn (TournamentPayout $p) => [
                        $p->tournament->title, $p->recipientName(), $p->recipientLabel(), $p->bank_name, $p->bank_account_number,
                        $p->bank_account_name, $p->amount, $p->isTransferred() ? 'Sudah ditransfer' : 'Menunggu transfer',
                        $p->transferred_at?->format('Y-m-d H:i'), $p->note,
                    ]),
                )),
        ];
    }
}
