<?php

namespace App\Filament\Admin\Resources\Settlements\Pages;

use App\Filament\Admin\Resources\Settlements\SettlementResource;
use App\Models\Settlement;
use App\Services\SettlementService;
use App\Support\CsvExport;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSettlements extends ListRecords
{
    protected static string $resource = SettlementResource::class;

    public function getSubheading(): ?string
    {
        return 'Dibuat otomatis tiap Senin 01.00 untuk periode main Senin–Minggu sebelumnya. Transfer ke rekening venue, lalu tandai di sini dengan bukti transfer.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')->label('Buat settlement minggu lalu')->icon('heroicon-o-arrow-path')->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Biasanya berjalan otomatis tiap Senin. Aman dijalankan ulang: booking yang sudah masuk settlement tidak dihitung dua kali.')
                ->action(function (SettlementService $service): void {
                    $count = $service->generate(CarbonImmutable::today()->subWeek());
                    Notification::make()->title("Settlement dibuat untuk {$count} venue")->success()->send();
                }),
            Action::make('export')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => CsvExport::download(
                    'settlement-'.now()->format('Ymd-His').'.csv',
                    ['Periode mulai', 'Periode selesai', 'Venue', 'Bank', 'No. rekening', 'Atas nama', 'Booking', 'Sewa', 'Promo jam sepi', 'Komisi', 'Transfer ke venue', 'Status', 'Ditransfer'],
                    $this->getFilteredSortedTableQuery()->with('venue')->lazy()->map(fn (Settlement $s) => [
                        $s->period_start->toDateString(), $s->period_end->toDateString(), $s->venue->name,
                        $s->venue->bank_name, $s->venue->bank_account_number, $s->venue->bank_account_name,
                        $s->bookings_count, $s->gross, $s->discount, $s->commission, $s->net, $s->statusLabel(),
                        $s->transferred_at?->format('Y-m-d H:i'),
                    ]),
                )),
        ];
    }
}
