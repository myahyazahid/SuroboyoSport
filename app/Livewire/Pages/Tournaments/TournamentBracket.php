<?php

namespace App\Livewire\Pages\Tournaments;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentFormat;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Services\TournamentBracketService;
use App\Support\PlayerAuth;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Halaman publik bagan, klasemen, dan jadwal pertandingan turnamen. */
#[Layout('layouts.app')]
class TournamentBracket extends Component
{
    public Tournament $tournament;

    #[Url(as: 'tab')]
    public string $tab = '';

    public function mount(Tournament $tournament): void
    {
        abort_unless($tournament->isPublic(), 404);
        $this->tournament = $tournament;
        if (! in_array($this->tab, $this->tabs(), true)) {
            $this->tab = $this->tabs()[0];
        }
    }

    /** @return list<string> */
    private function tabs(): array
    {
        return match ($this->tournament->format) {
            TournamentFormat::Knockout => ['bagan', 'jadwal'],
            TournamentFormat::RoundRobin => ['klasemen', 'jadwal'],
            TournamentFormat::GroupKnockout => ['klasemen', 'bagan', 'jadwal'],
        };
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, $this->tabs(), true) ? $tab : $this->tabs()[0];
    }

    public function render(TournamentBracketService $bracket): View
    {
        $t = $this->tournament->loadMissing(['venue', 'organizer', 'champion']);
        $matches = $t->matches()->with(['home', 'away', 'court'])->get();
        $rounds = $bracket->knockoutRounds($t);

        $player = PlayerAuth::player();
        $mineId = $player
            ? $t->registrations()->where('user_id', $player->id)->where('status', RegistrationStatus::Confirmed)->value('id')
            : null;

        $knockout = $matches->where('stage', TournamentMatch::STAGE_KNOCKOUT);

        return view('livewire.pages.tournaments.tournament-bracket', [
            't' => $t,
            'tabs' => $this->tabs(),
            'mineId' => $mineId,
            'rounds' => $rounds,
            'bracketRounds' => $knockout->where('is_third_place', false)->sortBy('position')->groupBy('round')->sortKeys(),
            'thirdPlace' => $knockout->firstWhere('is_third_place', true),
            'standings' => match ($t->format) {
                TournamentFormat::RoundRobin => ['' => $bracket->standings($matches->where('stage', TournamentMatch::STAGE_LEAGUE))],
                TournamentFormat::GroupKnockout => $bracket->groupStandings($t),
                default => [],
            },
            'advance' => $t->format === TournamentFormat::GroupKnockout ? (int) ($t->format_settings['advance_per_group'] ?? 2) : 1,
            'days' => $matches->filter(fn (TournamentMatch $m) => $m->isPlayable() || $m->status->value === 'pending')
                ->sortBy([fn ($a, $b) => ($a->scheduled_at?->timestamp ?? PHP_INT_MAX) <=> ($b->scheduled_at?->timestamp ?? PHP_INT_MAX), ['id', 'asc']])
                ->groupBy(fn (TournamentMatch $m) => $m->scheduled_at?->toDateString() ?? 'tba'),
        ])->title('Bagan '.$t->title);
    }
}
