<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Promo;
use App\Models\Venue;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Data papan jadwal venue: lapangan × jam untuk satu tanggal. */
class VenueSchedule
{
    /** @var Collection<int, Court> */
    public Collection $courts;

    /** @var Collection<int, Booking> */
    public Collection $bookings;

    /** @var Collection<int, Promo> */
    public Collection $promos;

    /** @var list<int> */
    public array $hours = [];

    public function __construct(public Venue $venue, public CarbonImmutable $date)
    {
        app(BookingService::class)->releaseExpiredHolds();

        $this->courts = $venue->activeCourts()->with(['operatingHours', 'priceRules'])->get();
        $this->bookings = Booking::where('venue_id', $venue->id)
            ->where('date', $date->toDateString())
            ->whereIn('status', collect(BookingStatus::cases())->filter->holdsSlots()->all())
            ->with('tournament')
            ->orderBy('start_hour')
            ->get();
        $this->promos = Promo::where('venue_id', $venue->id)->runningOn($date)->get();

        $open = $this->courts->map(fn (Court $c) => $c->hoursOn($date))->filter();
        if ($open->isNotEmpty()) {
            $this->hours = range($open->min(fn ($h) => $h[0]), $open->max(fn ($h) => $h[1]) - 1);
        }
    }

    public function bookingAt(Court $court, int $hour): ?Booking
    {
        return $this->bookings->first(fn (Booking $b) => $b->court_id === $court->id && $hour >= $b->start_hour && $hour < $b->end_hour);
    }

    public function isOpen(Court $court, int $hour): bool
    {
        return in_array($hour, $court->slotHoursOn($this->date), true);
    }

    /** Slot jam ini sudah selesai (tidak bisa diisi lagi). */
    public function isOver(int $hour): bool
    {
        return $this->date->setTime($hour + 1, 0)->lte(now());
    }

    public function promoAt(Court $court, int $hour): ?Promo
    {
        return Promo::bestFor($this->promos, $court->id, $this->date, $hour);
    }

    /**
     * Jam kosong berurutan mulai dari $hour (untuk pilihan durasi booking offline / blokir).
     *
     * @return list<int>
     */
    public function freeRunFrom(Court $court, int $hour): array
    {
        $run = [];
        for ($h = $hour; $this->isOpen($court, $h) && ! $this->bookingAt($court, $h); $h++) {
            $run[] = $h;
        }

        return $run;
    }

    /** @return array{booked: int, open: int} jam terisi (tidak termasuk blokir) & jam buka. */
    public function occupancy(): array
    {
        $open = $this->courts->sum(fn (Court $c) => count($c->slotHoursOn($this->date)));
        $blocked = $this->bookings->filter->isBlock()->sum(fn (Booking $b) => $b->hours());
        $booked = $this->bookings->reject->isBlock()->sum(fn (Booking $b) => $b->hours());

        return ['booked' => $booked, 'open' => max(0, $open - $blocked)];
    }
}
