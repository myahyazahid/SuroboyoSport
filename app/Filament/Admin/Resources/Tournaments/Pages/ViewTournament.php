<?php

namespace App\Filament\Admin\Resources\Tournaments\Pages;

use App\Filament\Admin\Resources\Tournaments\TournamentResource;
use App\Filament\Shared\Tournaments\TournamentActions;
use Filament\Resources\Pages\ViewRecord;

class ViewTournament extends ViewRecord
{
    protected static string $resource = TournamentResource::class;

    public function getTitle(): string
    {
        return $this->record->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            TournamentActions::approve(),
            TournamentActions::reject(),
            TournamentActions::toggleFeatured(),
            TournamentActions::cancel(asAdmin: true),
        ];
    }
}
