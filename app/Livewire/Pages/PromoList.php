<?php

namespace App\Livewire\Pages;

use App\Models\PromoCode;
use App\Services\PromoFeed;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Tab "Promo": promo jam sepi dari venue + kode promo komunitas yang dibuka untuk umum. */
#[Layout('layouts.app')]
class PromoList extends Component
{
    public function render(PromoFeed $feed): View
    {
        return view('livewire.pages.promo-list', [
            'today' => $feed->today(),
            'running' => $feed->running(),
            'codes' => PromoCode::shownToPlayers()->withCount('activeBookings')->orderByDesc('discount_value')->get(),
        ])->title('Promo');
    }
}
