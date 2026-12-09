<?php

namespace App\Filament\Mitra\Resources\Bookings\Pages;

use App\Filament\Mitra\Resources\Bookings\BookingResource;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;
}
