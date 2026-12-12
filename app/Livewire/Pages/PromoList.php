<?php

namespace App\Livewire\Pages;

use App\Enums\Sport;
use App\Models\Court;
use App\Models\Promo;
use App\Models\PromoCode;
use App\Services\PromoFeed;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Tab "Promo": promo jam sepi dari venue + kode promo komunitas yang dibuka untuk umum. */
#[Layout('layouts.app')]
class PromoList extends Component
{
    /** Filter olahraga (nilai enum Sport), kosong = semua. */
    #[Url(as: 'olahraga')]
    public string $sport = '';

    public function setSport(string $sport): void
    {
        $this->sport = Sport::tryFrom($sport)?->value ?? '';
    }

    public function render(PromoFeed $feed): View
    {
        $running = $feed->running();
        $today = $feed->today();

        if ($this->sport !== '') {
            $today = $today->filter(fn (array $row) => in_array($this->sport, $row['sports'], true))->values();
            $running = $running->filter(fn (Promo $p) => $p->venue->activeCourts
                ->filter(fn (Court $c) => empty($p->court_ids) || in_array($c->id, array_map('intval', $p->court_ids), true))
                ->contains(fn (Court $c) => $c->sport->value === $this->sport))->values();
        }

        return view('livewire.pages.promo-list', [
            'today' => $today,
            'running' => $running,
            'hero' => $feed->running()->first(),
            'codes' => PromoCode::shownToPlayers()->withCount('activeBookings')->orderByDesc('discount_value')->get(),
            'sports' => Sport::cases(),
        ])->title('Promo');
    }
}
