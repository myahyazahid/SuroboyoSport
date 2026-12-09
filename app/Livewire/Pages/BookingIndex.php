<?php

namespace App\Livewire\Pages;

use App\Models\Booking;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Booking yang dibuat dari perangkat ini (disimpan di sesi, karena pemain tidak perlu akun). */
#[Layout('layouts.app')]
class BookingIndex extends Component
{
    public function render(): View
    {
        $bookings = Booking::whereIn('code', session('bookings', []))
            ->with(['venue', 'court'])
            ->latest()
            ->get();

        return view('livewire.pages.booking-index', ['bookings' => $bookings])->title('Booking saya');
    }
}
