<?php

namespace App\Filament\Admin\Resources\Tournaments\Pages;

use App\Enums\TournamentStatus;
use App\Filament\Admin\Resources\Tournaments\TournamentResource;
use App\Models\Tournament;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTournaments extends ListRecords
{
    protected static string $resource = TournamentResource::class;

    public function getSubheading(): ?string
    {
        return 'Turnamen tayang di aplikasi pemain setelah ditayangkan admin. Turnamen EO baru masuk antrean setelah venue setuju.';
    }

    public function getTabs(): array
    {
        $waiting = Tournament::where('status', TournamentStatus::AwaitingApproval)->count();

        return [
            'waiting' => Tab::make('Perlu ditinjau')
                ->badge($waiting ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TournamentStatus::AwaitingApproval)),
            'venue' => Tab::make('Menunggu venue')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TournamentStatus::AwaitingVenue)),
            'live' => Tab::make('Tayang')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing])),
            'all' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Tournament::where('status', TournamentStatus::AwaitingApproval)->exists() ? 'waiting' : 'all';
    }
}
