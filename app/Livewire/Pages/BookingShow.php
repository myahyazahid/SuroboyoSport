<?php

namespace App\Livewire\Pages;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class BookingShow extends Component
{
    public Booking $booking;

    public function mount(Booking $booking): void
    {
        $this->booking = $booking;
    }

    /** Dipanggil wire:poll dan saat hitung mundur habis. */
    public function refreshStatus(BookingService $service): void
    {
        $service->releaseExpiredHolds();
        $this->booking->refresh();
    }

    public function cancel(BookingService $service): void
    {
        $this->booking->refresh();

        if ($this->booking->status === BookingStatus::AwaitingPayment) {
            $service->cancel($this->booking);
            $this->booking->refresh();
        }
    }

    public function render(): View
    {
        $this->booking->loadMissing(['venue', 'court']);

        return view('livewire.pages.booking-show')->title('Booking '.$this->booking->code);
    }
}
