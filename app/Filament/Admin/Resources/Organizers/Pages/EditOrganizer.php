<?php

namespace App\Filament\Admin\Resources\Organizers\Pages;

use App\Filament\Admin\Resources\Organizers\OrganizerResource;
use App\Support\Phone;
use Filament\Resources\Pages\EditRecord;

class EditOrganizer extends EditRecord
{
    protected static string $resource = OrganizerResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['phone'] = Phone::normalize($data['phone']) ?? $data['phone'];

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
