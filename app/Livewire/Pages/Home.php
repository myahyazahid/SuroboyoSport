<?php

namespace App\Livewire\Pages;

use App\Enums\Sport;
use App\Models\Venue;
use Illuminate\Contracts\View\View;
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

    public function render(): View
    {
        return view('livewire.pages.home', [
            'sports' => $this->sports(),
            'venues' => Venue::query()->active()->whereHas('activeCourts')
                ->with('activeCourts.priceRules')->orderBy('name')->limit(6)->get(),
        ]);
    }
}
