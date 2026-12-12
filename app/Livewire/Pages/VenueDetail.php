<?php

namespace App\Livewire\Pages;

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

        $this->venue = $venue->load('activeCourts');
    }

    public function render(): View
    {
        return view('livewire.pages.venue-detail', [
            'courts' => $this->venue->activeCourts,
        ])->title($this->venue->name);
    }
}
