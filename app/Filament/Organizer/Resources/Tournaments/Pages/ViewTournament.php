<?php

namespace App\Filament\Organizer\Resources\Tournaments\Pages;

use App\Filament\Organizer\Resources\Tournaments\TournamentResource;
use App\Filament\Shared\Tournaments\TournamentActions;
use Filament\Actions\EditAction;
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
            EditAction::make()->label('Ubah'),
            TournamentActions::submit(),
            TournamentActions::cancel(),
        ];
    }
}
