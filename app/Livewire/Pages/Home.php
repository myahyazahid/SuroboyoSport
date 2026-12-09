<?php

namespace App\Livewire\Pages;

use App\Enums\Sport;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Promo;
use App\Models\Venue;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Booking lapangan di Surabaya')]
class Home extends Component
{
    /**
     * Cabang olahraga yang tampil di beranda.
     *
     * @return list<Sport>
     */
    public function sports(): array
    {
        return Sport::cases();
    }

    /**
     * Promo jam sepi yang masih bisa dipakai hari ini, beserta jumlah slot promo yang masih kosong.
     *
     * @return Collection<int, array{promo: Promo, venue: Venue, free: int, from: int, price: int|null}>
     */
    public function todayPromos(): Collection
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
                $courts = $promo->venue->activeCourts->filter(fn (Court $c) => empty($promo->court_ids) || in_array($c->id, array_map('intval', $promo->court_ids), true));

                foreach ($courts as $court) {
                    $taken = BookingSlot::where('court_id', $court->id)->where('date', $today->toDateString())->pluck('start_hour')->all();
                    foreach ($court->slotHoursOn($today) as $h) {
                        if ($promo->appliesTo($court->id, $today, $h) && ! in_array($h, $taken, true) && ! $service->isPast($today, $h)) {
                            $free++;
                            $from = $from === null ? $h : min($from, $h);
                            $p = $court->priceAt($today, $h);
                            $p -= $promo->discountFor($p);
                            $price = $price === null ? $p : min($price, $p);
                        }
                    }
                }

                return ['promo' => $promo, 'venue' => $promo->venue, 'free' => $free, 'from' => $from, 'price' => $price];
            })
            ->filter(fn (array $row) => $row['free'] > 0)
            ->sortByDesc(fn (array $row) => $row['promo']->discount_percent)
            ->unique(fn (array $row) => $row['venue']->id)
            ->take(6)
            ->values();
    }

    public function render(): View
    {
        return view('livewire.pages.home', [
            'promos' => $this->todayPromos(),
            'sports' => $this->sports(),
            'venues' => Venue::query()->active()->whereHas('activeCourts')
                ->with('activeCourts.priceRules')->orderBy('name')->limit(6)->get(),
        ]);
    }
}
