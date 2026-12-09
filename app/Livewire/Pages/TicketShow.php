<?php

namespace App\Livewire\Pages;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\QrCode;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** E-tiket tanpa login: dibuka dari link WA, dicek penjaga venue saat pemain datang. */
#[Layout('layouts.app')]
class TicketShow extends Component
{
    public Booking $booking;

    public function mount(Booking $booking): void
    {
        $this->booking = $booking;
    }

    public function render(): View
    {
        $b = $this->booking->loadMissing(['venue', 'court']);
        $valid = $b->status === BookingStatus::Paid;
        $finished = $valid && $b->day()->setTime($b->end_hour, 0)->isPast();

        return view('livewire.pages.ticket-show', [
            'valid' => $valid,
            'finished' => $finished,
            'qr' => $valid ? QrCode::svg($b->ticketUrl()) : null,
        ])->title('E-tiket '.$b->code);
    }
}
