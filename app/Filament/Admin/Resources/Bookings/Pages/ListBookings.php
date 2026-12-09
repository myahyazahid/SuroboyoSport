<?php

namespace App\Filament\Admin\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Admin\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    public function getSubheading(): ?string
    {
        return 'Cocokkan nominal unik dengan mutasi rekening, lalu Approve atau Tolak.';
    }

    public function getTabs(): array
    {
        $status = fn (BookingStatus ...$statuses) => fn (Builder $query) => $query->whereIn('status', $statuses);
        $waiting = Booking::where('status', BookingStatus::AwaitingVerification)->count();

        return [
            'verifikasi' => Tab::make('Perlu verifikasi')
                ->modifyQueryUsing(fn (Builder $query) => $status(BookingStatus::AwaitingVerification)($query)->reorder('expires_at'))
                ->badge($waiting ?: null)->badgeColor('warning'),
            'menunggu' => Tab::make('Belum bayar')->modifyQueryUsing($status(BookingStatus::AwaitingPayment)),
            'lunas' => Tab::make('Lunas')->modifyQueryUsing($status(BookingStatus::Paid)),
            'ditolak' => Tab::make('Ditolak / batal')
                ->modifyQueryUsing($status(BookingStatus::Rejected, BookingStatus::Expired, BookingStatus::Cancelled)),
            'semua' => Tab::make('Semua'),
        ];
    }
}
