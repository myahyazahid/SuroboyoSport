<?php

namespace App\Filament\Admin\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Admin\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    public function getSubheading(): ?string
    {
        return 'Cocokkan nominal unik dengan mutasi rekening, lalu Approve atau Tolak. Semua transaksi bisa difilter dan diekspor ke CSV (Excel).';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => CsvExport::download(
                    'transaksi-'.now()->format('Ymd-His').'.csv',
                    ['Kode', 'Dibuat', 'Tanggal main', 'Jam', 'Venue', 'Lapangan', 'Pemesan', 'WhatsApp', 'Sumber', 'Status',
                        'Sewa', 'Promo jam sepi', 'Kode promo', 'Potongan kode', 'Biaya layanan', 'Total', 'Nominal transfer',
                        'Komisi', 'Untuk venue', 'Refund', 'Settlement'],
                    $this->getFilteredSortedTableQuery()->with(['venue', 'court', 'payment', 'promoCode', 'settlement'])->lazy()
                        ->map(fn (Booking $b) => [
                            $b->code, $b->created_at->format('Y-m-d H:i'), $b->date, $b->timeLabel(), $b->venue->name, $b->court->name,
                            $b->customer_name, $b->customer_phone, $b->source->label(), $b->status->label(),
                            $b->court_price, $b->discount, $b->promoCode?->code, $b->code_discount, $b->service_fee, $b->total,
                            $b->payment?->amount, $b->commission, $b->source->isOnline() ? $b->venueAmount() : null,
                            $b->refund_amount, $b->settlement?->periodLabel(),
                        ]),
                )),
        ];
    }

    public function getTabs(): array
    {
        $status = fn (BookingStatus ...$statuses) => fn (Builder $query) => $query->whereIn('status', $statuses);
        $waiting = Booking::where('status', BookingStatus::AwaitingVerification)->count();
        $needsRefund = Booking::where('status', BookingStatus::NeedsRefund)->count();

        return [
            'verifikasi' => Tab::make('Perlu verifikasi')
                ->modifyQueryUsing(fn (Builder $query) => $status(BookingStatus::AwaitingVerification)($query)->reorder('expires_at'))
                ->badge($waiting ?: null)->badgeColor('warning'),
            'menunggu' => Tab::make('Belum bayar')->modifyQueryUsing($status(BookingStatus::AwaitingPayment)),
            'lunas' => Tab::make('Lunas')->modifyQueryUsing($status(BookingStatus::Paid)),
            'ditolak' => Tab::make('Ditolak / batal')
                ->modifyQueryUsing($status(BookingStatus::Rejected, BookingStatus::Expired, BookingStatus::Cancelled)),
            'refund' => Tab::make('Refund')->modifyQueryUsing($status(BookingStatus::NeedsRefund, BookingStatus::Refunded))
                ->badge($needsRefund ?: null)->badgeColor('danger'),
            'semua' => Tab::make('Semua'),
        ];
    }
}
