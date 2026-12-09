<?php

namespace App\Livewire\Pages;

use App\Enums\Sport;
use App\Models\Venue;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Cari venue')]
class VenueList extends Component
{
    #[Url(as: 'olahraga')]
    public string $sport = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function setSport(string $sport): void
    {
        $this->sport = $this->sport === $sport ? '' : $sport;
    }

    /** @return Collection<int, Venue> */
    #[Computed]
    public function venues(): Collection
    {
        $sport = Sport::tryFrom($this->sport);

        return Venue::query()
            ->active()
            ->whereHas('activeCourts', fn (Builder $q) => $sport ? $q->where('sport', $sport) : $q)
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('district', 'like', '%'.$this->search.'%')))
            ->with(['activeCourts' => fn ($q) => $sport ? $q->where('sport', $sport)->with('priceRules') : $q->with('priceRules')])
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.pages.venue-list', [
            'sports' => Sport::cases(),
            'activeSport' => Sport::tryFrom($this->sport),
        ]);
    }
}
