<?php

namespace App\Livewire\Pages\Tournaments;

use App\Enums\RegistrationStatus;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Services\TournamentRegistrationService;
use App\Support\PlayerAuth;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TournamentShow extends Component
{
    public Tournament $tournament;

    public function mount(Tournament $tournament): void
    {
        abort_unless($tournament->isPublic(), 404);
        $this->tournament = $tournament;
    }

    public function render(): View
    {
        $t = $this->tournament->loadMissing(['venue', 'organizer', 'champion']);
        $player = PlayerAuth::player();

        $mine = $player
            ? TournamentRegistration::where('tournament_id', $t->id)->where('user_id', $player->id)
                ->whereIn('status', RegistrationStatus::holding())->latest('id')->first()
            : null;
        if ($mine && $mine->status === RegistrationStatus::AwaitingPayment && ! $mine->isHoldActive()) {
            $mine = null;
        }

        return view('livewire.pages.tournaments.tournament-show', [
            't' => $t,
            'participants' => $t->registrations()->where('status', RegistrationStatus::Confirmed)->orderBy('approved_at')->get(['team_name', 'members']),
            'remaining' => $t->remainingSpots(),
            'mine' => $mine,
            'serviceFee' => $t->entry_fee > 0 ? TournamentRegistrationService::serviceFee() : 0,
        ])->title($t->title);
    }
}
