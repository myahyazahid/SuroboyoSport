<?php

namespace App\Livewire\Pages\Tournaments;

use App\Enums\ParticipantType;
use App\Exceptions\TournamentException;
use App\Models\Tournament;
use App\Services\TournamentRegistrationService;
use App\Support\PlayerAuth;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Form pendaftaran peserta. Wajib login Google + nomor WA terverifikasi (nomor kapten = nomor akun). */
#[Layout('layouts.app')]
class TournamentRegister extends Component
{
    public Tournament $tournament;

    public string $teamName = '';

    /** @var list<string> */
    public array $members = [];

    public string $note = '';

    public ?string $error = null;

    public function mount(Tournament $tournament): void
    {
        abort_unless($tournament->isPublic(), 404);
        $this->tournament = $tournament;

        $count = match ($tournament->participant_type) {
            ParticipantType::Team => max(1, (int) $tournament->min_members),
            ParticipantType::Pair => 2,
            ParticipantType::Single => 1,
        };
        $this->members = array_fill(0, $count, '');
        $this->members[0] = (string) PlayerAuth::player()?->name;
    }

    public function addMember(): void
    {
        if ($this->tournament->participant_type === ParticipantType::Team && count($this->members) < $this->tournament->max_members) {
            $this->members[] = '';
        }
    }

    public function removeMember(int $index): void
    {
        $min = $this->tournament->participant_type === ParticipantType::Team ? $this->tournament->min_members : count($this->members);
        if ($index > 0 && count($this->members) > $min) {
            unset($this->members[$index]);
            $this->members = array_values($this->members);
        }
    }

    public function submit(TournamentRegistrationService $service): void
    {
        $player = PlayerAuth::player();
        if (! $player) {
            $this->error = 'Masuk dulu untuk mendaftar.';

            return;
        }

        try {
            $reg = $service->register($player, $this->tournament, [
                'team_name' => $this->teamName,
                'members' => $this->members,
                'note' => $this->note,
            ]);
        } catch (TournamentException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $this->redirectRoute('tournament-registrations.show', $reg, navigate: true);
    }

    public function render(): View
    {
        $t = $this->tournament->loadMissing('venue');

        return view('livewire.pages.tournaments.tournament-register', [
            't' => $t,
            'player' => PlayerAuth::player(),
            'googleEnabled' => PlayerAuth::googleEnabled(),
            'serviceFee' => $t->entry_fee > 0 ? TournamentRegistrationService::serviceFee() : 0,
            'remaining' => $t->remainingSpots(),
        ])->title('Daftar '.$t->title);
    }
}
