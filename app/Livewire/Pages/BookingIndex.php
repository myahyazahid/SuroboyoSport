<?php

namespace App\Livewire\Pages;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\TournamentRegistration;
use App\Support\PlayerAuth;
use App\Support\QrCode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Booking dari perangkat ini (disimpan di sesi) ditambah semua booking milik akun pemain kalau sudah login.
 * Login opsional: tamu tetap bisa booking, hanya riwayatnya terikat ke browser.
 * Dibagi tiga tab: Aktif (belum main), Selesai (sudah lewat jam main), Batal (kedaluwarsa/dibatalkan/ditolak/refund).
 */
#[Layout('layouts.app')]
class BookingIndex extends Component
{
    #[Url(as: 'tab', except: 'aktif')]
    public string $tab = 'aktif';

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['aktif', 'selesai', 'batal', 'turnamen'], true) ? $tab : 'aktif';
    }

    /** Booking pemain/perangkat ini, dikelompokkan per tab. @return array<string, Collection<int, Booking>> */
    private function grouped(): array
    {
        $player = PlayerAuth::player();

        $bookings = Booking::query()
            ->where(function ($q) use ($player): void {
                $q->whereIn('code', session('bookings', []));
                if ($player) {
                    $q->orWhere('user_id', $player->id);
                }
            })
            ->where('status', '!=', BookingStatus::Blocked)
            ->with(['venue', 'court'])
            ->latest()
            ->get();

        $ended = fn (Booking $b) => $b->day()->setTime($b->end_hour, 0)->isPast();
        $cancelled = [BookingStatus::Expired, BookingStatus::Cancelled, BookingStatus::Rejected, BookingStatus::Refunded, BookingStatus::NeedsRefund];
        $byPlayTime = fn (Booking $b) => $b->day()->format('Ymd').sprintf('%02d', $b->start_hour);

        return [
            'aktif' => $bookings->filter(fn (Booking $b) => ! in_array($b->status, $cancelled, true) && ! ($b->status === BookingStatus::Paid && $ended($b)))
                ->sortBy($byPlayTime)->values(),
            'selesai' => $bookings->filter(fn (Booking $b) => $b->status === BookingStatus::Paid && $ended($b))
                ->sortByDesc($byPlayTime)->values(),
            'batal' => $bookings->filter(fn (Booking $b) => in_array($b->status, $cancelled, true))->values(),
        ];
    }

    public function render(): View
    {
        $player = PlayerAuth::player();
        $groups = $this->grouped();
        $registrations = $player
            ? TournamentRegistration::with('tournament.venue')->where('user_id', $player->id)->latest('id')->get()
            : collect();
        $list = $groups[$this->tab] ?? collect();

        // Kartu "Main berikutnya": booking lunas terdekat yang belum lewat.
        $next = $this->tab === 'aktif' ? $list->first(fn (Booking $b) => $b->status === BookingStatus::Paid) : null;

        return view('livewire.pages.booking-index', [
            'list' => $next ? $list->reject(fn (Booking $b) => $b->is($next))->values() : $list,
            'next' => $next,
            'qr' => $next ? QrCode::svg($next->ticketUrl()) : null,
            'counts' => array_map(fn (Collection $c) => $c->count(), $groups),
            'total' => array_sum(array_map(fn (Collection $c) => $c->count(), $groups)),
            'player' => $player,
            'registrations' => $registrations,
            'googleEnabled' => PlayerAuth::googleEnabled(),
        ])->title('Booking saya');
    }
}
