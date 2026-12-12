<?php

namespace App\Filament\Mitra\Resources\Tournaments\Pages;

use App\Filament\Mitra\Resources\Tournaments\TournamentResource;
use App\Filament\Shared\Tournaments\TournamentForm;
use Filament\Resources\Pages\CreateRecord;

class CreateTournament extends CreateRecord
{
    protected static string $resource = TournamentResource::class;

    protected static bool $canCreateAnother = false;

    protected static ?string $title = 'Buat turnamen venue';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = TournamentForm::normalize($data);
        $data['venue_id'] = auth()->user()->venue_id;
        $data['organizer_id'] = null;
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draf tersimpan. Cek lagi lalu klik Ajukan.';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
