<?php

namespace App\Livewire\Pages;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class VenueDetail extends Component
{
    public Venue $venue;

    public function mount(Venue $venue): void
    {
        abort_unless($venue->is_active, 404);

        $this->venue = $venue->load(['activeCourts.operatingHours', 'activeCourts.priceRules']);
    }

    public function render(): View
    {
        $today = now();

        return view('livewire.pages.venue-detail', [
            'courts' => $this->venue->activeCourts,
            'today' => $today,
        ])->title($this->venue->name);
    }

    /** Ringkasan jam buka hari ini untuk satu lapangan. */
    public static function hoursLabel(Court $court, $date): string
    {
        $hours = $court->hoursOn($date);

        return $hours ? sprintf('%02d:00–%02d:00', $hours[0], $hours[1]) : 'Tutup hari ini';
    }
}
