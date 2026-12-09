<?php

namespace App\Livewire\Pages;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\VenueBookingService;
use App\Support\QrCode;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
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

    public ?string $staffMessage = null;

    /** Penjaga venue (login di panel mitra) bisa scan QR tiket lalu menandai pemain datang dari sini. */
    public function isVenueStaff(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->venue_id !== null && $user->venue_id === $this->booking->venue_id;
    }

    public function checkIn(VenueBookingService $service): void
    {
        abort_unless($this->isVenueStaff(), 403);

        try {
            $service->checkIn(auth()->user(), $this->booking);
            $this->staffMessage = null;
        } catch (InvalidArgumentException $e) {
            $this->staffMessage = $e->getMessage();
        }

        $this->booking->refresh();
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
