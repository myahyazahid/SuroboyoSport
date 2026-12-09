<?php

namespace App\Livewire\Pages;

use App\Models\Booking;
use App\Support\PlayerAuth;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Booking dari perangkat ini (disimpan di sesi) ditambah semua booking milik akun pemain kalau sudah login.
 * Login opsional: tamu tetap bisa booking, hanya riwayatnya terikat ke browser.
 */
#[Layout('layouts.app')]
class BookingIndex extends Component
{
    public function render(): View
    {
        $player = PlayerAuth::player();

        $bookings = Booking::query()
            ->where(function ($q) use ($player): void {
                $q->whereIn('code', session('bookings', []));
                if ($player) {
                    $q->orWhere('user_id', $player->id);
                }
            })
            ->with(['venue', 'court'])
            ->latest()
            ->get();

        return view('livewire.pages.booking-index', [
            'bookings' => $bookings,
            'player' => $player,
            'googleEnabled' => PlayerAuth::googleEnabled(),
        ])->title('Booking saya');
    }
}
