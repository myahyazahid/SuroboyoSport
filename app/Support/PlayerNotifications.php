<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Notifikasi pemain, disusun dari riwayat booking & pembayaran (bukan tabel terpisah),
 * jadi tamu tanpa akun pun dapat notifikasi dari booking yang tersimpan di browser.
 * Tanda "sudah dibaca": users.notifications_read_at untuk pemain login, sesi untuk tamu.
 */
class PlayerNotifications
{
    public const SESSION_KEY = 'notifications_read_at';

    /** @var Collection<int, array{key: string, at: CarbonImmutable, tone: string, title: string, body: string, url: string, kind: string, ticket: array{code: string, when: string}|null, unread: bool}>|null */
    private ?Collection $items = null;

    public function __construct(private ?User $player, private array $guestCodes) {}

    public static function current(): self
    {
        return new self(PlayerAuth::player(), session('bookings', []));
    }

    public function readAt(): ?CarbonImmutable
    {
        $at = $this->player ? $this->player->notifications_read_at : session(self::SESSION_KEY);

        return $at ? CarbonImmutable::parse($at) : null;
    }

    /** @return Collection<int, array{key: string, at: CarbonImmutable, tone: string, title: string, body: string, url: string, kind: string, ticket: array{code: string, when: string}|null, unread: bool}> */
    public function items(): Collection
    {
        if ($this->items !== null) {
            return $this->items;
        }

        if (! $this->player && $this->guestCodes === []) {
            return $this->items = collect();
        }

        $bookings = Booking::query()
            ->where(function ($q): void {
                $q->whereIn('code', $this->guestCodes);
                if ($this->player) {
                    $q->orWhere('user_id', $this->player->id);
                }
            })
            ->where('status', '!=', BookingStatus::Blocked)
            ->with(['venue', 'court', 'payments'])
            ->latest()
            ->limit(30)
            ->get();

        $readAt = $this->readAt();
        $now = CarbonImmutable::now();

        return $this->items = $bookings
            ->flatMap(fn (Booking $b) => $this->eventsFor($b, $now))
            ->filter(fn (array $e) => $e['at']->lte($now))
            ->sortByDesc(fn (array $e) => $e['at']->getTimestamp())
            ->take(50)
            ->map(fn (array $e) => $e + ['unread' => $readAt === null || $e['at']->gt($readAt)])
            ->values();
    }

    public function unreadCount(): int
    {
        return $this->items()->where('unread', true)->count();
    }

    public function markAllRead(): void
    {
        $now = CarbonImmutable::now();
        if ($this->player) {
            $this->player->forceFill(['notifications_read_at' => $now])->save();
        } else {
            session([self::SESSION_KEY => $now->toIso8601String()]);
        }
    }

    /** @return list<array{key: string, at: CarbonImmutable, tone: string, title: string, body: string, url: string, kind: string, ticket: array{code: string, when: string}|null}> */
    private function eventsFor(Booking $b, CarbonImmutable $now): array
    {
        $where = $b->venue->name.' · '.IndoDate::short($b->day()).' · '.$b->timeLabel();
        $show = route('bookings.show', $b);
        $at = fn (?CarbonInterface $t) => $t ? CarbonImmutable::instance($t) : null;
        $events = [];
        $add = function (string $type, ?CarbonImmutable $time, string $tone, string $title, string $body, ?string $url = null, ?array $ticket = null) use (&$events, $b, $show): void {
            if ($time) {
                $events[] = [
                    'key' => $b->code.'-'.$type, 'at' => $time, 'tone' => $tone, 'title' => $title, 'body' => $body, 'url' => $url ?? $show,
                    // Jenis untuk ikon & filter tab ("reminder" masuk tab Pengingat, sisanya tab Booking).
                    'kind' => explode('-', $type)[0], 'ticket' => $ticket,
                ];
            }
        };

        $add('created', $at($b->created_at), 'brand', 'Booking '.$b->code.' dibuat',
            $where.($b->isHoldActive() ? '. Bayar sebelum '.$b->expires_at->format('H:i').' supaya slot tidak lepas.' : '.'));

        foreach ($b->payments as $p) {
            $add('submitted-'.$p->id, $at($p->submitted_at), 'muted', 'Bukti bayar terkirim',
                'Admin sedang mengecek pembayaran '.$b->code.'.');
            if ($p->status === PaymentStatus::Rejected) {
                $add('rejected-'.$p->id, $at($p->verified_at ?? $p->updated_at), 'danger', 'Pembayaran ditolak',
                    ($p->reject_reason ?: 'Bukti bayar tidak sesuai').'. Buka booking untuk kirim ulang atau hubungi admin.');
            }
        }

        if ($b->paid_at) {
            $add('paid', $at($b->paid_at), 'ok', 'Lunas! E-tiket siap', $b->venue->name.' · '.$b->court->name.'. Tunjukkan e-tiket ke penjaga venue.', $b->ticketUrl(),
                ['code' => $b->code, 'when' => IndoDate::short($b->day()).' · '.sprintf('%02d.00', $b->start_hour)]);
        }

        match ($b->status) {
            BookingStatus::Expired => $add('expired', $at($b->expires_at ?? $b->updated_at), 'muted', 'Booking kedaluwarsa',
                $b->code.' lewat batas bayar, slot sudah dilepas.'),
            BookingStatus::Cancelled => $add('cancelled', $at($b->cancelled_at ?? $b->updated_at), 'muted', 'Booking dibatalkan', $where.'.'),
            BookingStatus::Rejected => $add('booking-rejected', $at($b->updated_at), 'danger', 'Booking ditolak', $where.'.'),
            BookingStatus::NeedsRefund => $add('refund-due', $at($b->updated_at), 'promo', 'Refund sedang diproses',
                'Dana '.$b->code.' akan dikembalikan admin.'),
            BookingStatus::Refunded => $add('refunded', $at($b->updated_at), 'ok', 'Refund selesai', 'Dana '.$b->code.' sudah dikembalikan.'),
            default => null,
        };

        // Pengingat main: muncul H-1 jam 18.00 (atau saat lunas kalau lebih telat), hilang setelah jam main lewat.
        if ($b->status === BookingStatus::Paid && $b->paid_at) {
            $start = $b->day()->setTime($b->start_hour, 0);
            $remindAt = $b->day()->subDay()->setTime(18, 0);
            $remindAt = $remindAt->lt($at($b->paid_at)) ? $at($b->paid_at)->addSecond() : $remindAt;
            if ($now->lt($start)) {
                $add('reminder', $remindAt, 'promo', $b->day()->isToday() ? 'Main hari ini jam '.sprintf('%02d.00', $b->start_hour) : 'Besok main jam '.sprintf('%02d.00', $b->start_hour),
                    $b->venue->name.' · '.$b->court->name.'. Datang 10 menit lebih awal ya.', $b->ticketUrl());
            }
        }

        return $events;
    }
}
