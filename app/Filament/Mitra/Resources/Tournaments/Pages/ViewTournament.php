<?php

namespace App\Filament\Mitra\Resources\Tournaments\Pages;

use App\Filament\Mitra\Resources\Tournaments\TournamentResource;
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
            TournamentActions::venueApprove(),
            TournamentActions::venueReject(),
            EditAction::make()->label('Ubah'),
            TournamentResource::submitAction(),
            TournamentResource::cancelAction(),
        ];
    }
}
