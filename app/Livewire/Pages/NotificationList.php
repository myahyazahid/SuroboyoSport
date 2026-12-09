<?php

namespace App\Livewire\Pages;

use App\Support\PlayerNotifications;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Notifikasi pemain: status booking, pembayaran, refund, dan pengingat main. Dibuka = ditandai sudah dibaca. */
#[Layout('layouts.app')]
class NotificationList extends Component
{
    /** @var Collection<int, array<string, mixed>> */
    protected Collection $items;

    public function mount(): void
    {
        $notifications = PlayerNotifications::current();
        $this->items = $notifications->items();
        $notifications->markAllRead();
    }

    public function render(): View
    {
        return view('livewire.pages.notification-list', [
            'items' => $this->items,
            'hasBookings' => auth()->check() || session('bookings', []) !== [],
        ])->title('Notifikasi');
    }
}
