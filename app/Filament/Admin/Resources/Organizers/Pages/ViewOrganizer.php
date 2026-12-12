<?php

namespace App\Filament\Admin\Resources\Organizers\Pages;

use App\Filament\Admin\Resources\Organizers\OrganizerResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrganizer extends ViewRecord
{
    protected static string $resource = OrganizerResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrganizerResource::verifyAction(),
            OrganizerResource::rejectAction(),
            EditAction::make()->label('Ubah'),
        ];
    }
}
