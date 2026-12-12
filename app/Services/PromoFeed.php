<?php

namespace App\Services;

use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Promo;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Promo jam sepi untuk sisi pemain (beranda dan halaman Promo). */
class PromoFeed
{
    /**
     * Promo jam sepi yang masih bisa dipakai hari ini, beserta jumlah slot promo yang masih kosong.
     *
     * @return Collection<int, array{promo: Promo, venue: Venue, free: int, from: int, price: int|null, normal: int|null, sports: list<string>}>
     */
    public function today(?int $limit = null): Collection
    {
        $today = CarbonImmutable::today();
        $service = app(BookingService::class);
        $service->releaseExpiredHolds();

        return Promo::runningOn($today)
            ->whereHas('venue', fn ($q) => $q->where('is_active', true))
            ->with(['venue.activeCourts' => fn ($q) => $q->with(['operatingHours', 'priceRules'])])
            ->get()
            ->filter(fn (Promo $p) => in_array($today->isoWeekday(), array_map('intval', $p->days ?? []), true))
            ->map(function (Promo $promo) use ($today, $service) {
                $free = 0;
                $from = null;
                $price = null;
                $normal = null;
                $courts = $promo->venue->activeCourts->filter(fn (Court $c) => empty($promo->court_ids) || in_array($c->id, array_map('intval', $promo->court_ids), true));

                foreach ($courts as $court) {
                    $taken = BookingSlot::where('court_id', $court->id)->where('date', $today->toDateString())->pluck('start_hour')->all();
                    foreach ($court->slotHoursOn($today) as $h) {
                        if ($promo->appliesTo($court->id, $today, $h) && ! in_array($h, $taken, true) && ! $service->isPast($today, $h)) {
                            $free++;
                            $from = $from === null ? $h : min($from, $h);
                            $base = $court->priceAt($today, $h);
                            $p = $base - $promo->discountFor($base);
                            if ($price === null || $p < $price) {
                                $price = $p;
                                $normal = $base;
                            }
                        }
                    }
                }

                return [
                    'promo' => $promo, 'venue' => $promo->venue, 'free' => $free, 'from' => $from, 'price' => $price, 'normal' => $normal,
                    'sports' => $courts->map(fn (Court $c) => $c->sport->value)->unique()->values()->all(),
                ];
            })
            ->filter(fn (array $row) => $row['free'] > 0)
            ->sortByDesc(fn (array $row) => $row['promo']->discount_percent)
            ->unique(fn (array $row) => $row['venue']->id)
            ->when($limit, fn (Collection $rows) => $rows->take($limit))
            ->values();
    }

    /**
     * Semua promo jam sepi yang sedang berlaku (hari apa pun), untuk daftar lengkap di halaman Promo.
     *
     * @return Collection<int, Promo>
     */
    public function running(): Collection
    {
        return Promo::runningOn(CarbonImmutable::today())
            ->whereHas('venue', fn ($q) => $q->where('is_active', true))
            ->with('venue.activeCourts')
            ->orderByDesc('discount_percent')
            ->get();
    }

    /** "Sen–Jum", "Sab, Min", atau "Setiap hari". */
    public static function daysLabel(array $days): string
    {
        $days = collect($days)->map(fn ($d) => (int) $d)->unique()->sort()->values();
        if ($days->count() === 7) {
            return 'Setiap hari';
        }
        $names = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $consecutive = $days->count() >= 3 && $days->last() - $days->first() === $days->count() - 1;

        return $consecutive
            ? $names[$days->first()].'–'.$names[$days->last()]
            : $days->map(fn ($d) => $names[$d])->implode(', ');
    }
}
