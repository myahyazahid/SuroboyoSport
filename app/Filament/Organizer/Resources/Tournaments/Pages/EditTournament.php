<?php

namespace App\Filament\Organizer\Resources\Tournaments\Pages;

use App\Filament\Organizer\Resources\Tournaments\TournamentResource;
use App\Filament\Shared\Tournaments\TournamentForm;
use Filament\Resources\Pages\EditRecord;

class EditTournament extends EditRecord
{
    protected static string $resource = TournamentResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return TournamentForm::normalize($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
