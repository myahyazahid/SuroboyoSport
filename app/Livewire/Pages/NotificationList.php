<?php

namespace App\Livewire\Pages;

use App\Support\PlayerNotifications;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Notifikasi pemain: status booking, pembayaran, refund, dan pengingat main.
 * Dibuka = ditandai sudah dibaca (badge lonceng di beranda hilang); titik "belum dibaca"
 * tetap tampil di kunjungan ini sampai pemain menekan "Tandai dibaca".
 */
#[Layout('layouts.app')]
class NotificationList extends Component
{
    /** Tab aktif: semua | booking | pengingat. */
    public string $tab = 'semua';

    /** @var list<string> Kunci notifikasi yang belum dibaca saat halaman dibuka. */
    public array $unread = [];

    public function mount(): void
    {
        $notifications = PlayerNotifications::current();
        $this->unread = $notifications->items()->where('unread', true)->pluck('key')->all();
        $notifications->markAllRead();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['semua', 'booking', 'pengingat'], true) ? $tab : 'semua';
    }

    public function markRead(): void
    {
        $this->unread = [];
    }

    public function render(): View
    {
        $all = PlayerNotifications::current()->items()
            ->map(fn (array $n) => ['unread' => in_array($n['key'], $this->unread, true)] + $n);

        $items = match ($this->tab) {
            'booking' => $all->where('kind', '!=', 'reminder'),
            'pengingat' => $all->where('kind', 'reminder'),
            default => $all,
        };

        $groups = $items->groupBy(function (array $n): string {
            $day = $n['at']->startOfDay();

            return match (true) {
                $day->isToday() => 'Hari ini',
                $day->isYesterday() => 'Kemarin',
                default => \App\Support\IndoDate::short($day),
            };
        });

        return view('livewire.pages.notification-list', [
            'groups' => $groups,
            'total' => $all->count(),
            'unreadCount' => count($this->unread),
        ])->title('Notifikasi');
    }
}
