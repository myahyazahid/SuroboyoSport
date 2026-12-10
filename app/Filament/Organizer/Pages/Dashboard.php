<?php

namespace App\Filament\Organizer\Pages;

use App\Enums\TournamentStatus;
use App\Models\Tournament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Beranda';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getSubheading(): ?string
    {
        return 'Ringkasan turnamen yang kamu selenggarakan.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.organizer.dashboard')->viewData(fn () => $this->stats()),
        ]);
    }

    /** @return array<string, mixed> */
    private function stats(): array
    {
        $organizer = auth()->user()?->organizer;
        $tournaments = $organizer
            ? Tournament::with('venue')->where('organizer_id', $organizer->id)->latest('id')->get()
            : collect();

        return [
            'organizer' => $organizer,
            'tournaments' => $tournaments->take(5),
            'counts' => [
                'active' => $tournaments->filter(fn (Tournament $t) => in_array($t->status, [TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true))->count(),
                'waiting' => $tournaments->filter(fn (Tournament $t) => in_array($t->status, [TournamentStatus::AwaitingVenue, TournamentStatus::AwaitingApproval], true))->count(),
                'draft' => $tournaments->filter(fn (Tournament $t) => $t->status->isEditable())->count(),
            ],
        ];
    }
}
