<?php

namespace App\Livewire\Pages\Tournaments;

use App\Enums\Sport;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Daftar turnamen untuk pemain: buka pendaftaran, berlangsung, selesai. */
#[Layout('layouts.app')]
class TournamentList extends Component
{
    #[Url(as: 'olahraga')]
    public string $sport = '';

    #[Url(as: 'tab', except: 'buka')]
    public string $tab = 'buka';

    public function setSport(string $sport): void
    {
        $this->sport = Sport::tryFrom($sport)?->value ?? '';
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['buka', 'berjalan', 'selesai'], true) ? $tab : 'buka';
    }

    public function render(): View
    {
        $statuses = match ($this->tab) {
            'berjalan' => [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing],
            'selesai' => [TournamentStatus::Finished],
            default => [TournamentStatus::Open],
        };

        $tournaments = Tournament::query()
            ->with('venue', 'organizer')
            ->whereIn('status', $statuses)
            ->when($this->sport !== '', fn ($q) => $q->where('sport', $this->sport))
            ->orderByDesc('is_featured')
            ->orderBy($this->tab === 'selesai' ? 'ends_on' : 'starts_on', $this->tab === 'selesai' ? 'desc' : 'asc')
            ->get();

        return view('livewire.pages.tournaments.tournament-list', [
            'tournaments' => $tournaments,
            'sports' => Sport::cases(),
            'openCount' => Tournament::where('status', TournamentStatus::Open)->count(),
        ])->title('Turnamen');
    }
}
