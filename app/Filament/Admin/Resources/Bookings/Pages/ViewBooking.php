<?php

namespace App\Filament\Admin\Resources\Bookings\Pages;

use App\Filament\Admin\Resources\Bookings\BookingResource;
use App\Filament\Admin\Resources\Bookings\VerificationActions;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'Booking '.$this->record->code;
    }

    protected function getHeaderActions(): array
    {
        return [
            VerificationActions::reject()->after(fn () => $this->refreshFormData([])),
            VerificationActions::approve()->after(fn () => $this->refreshFormData([])),
        ];
    }
}
