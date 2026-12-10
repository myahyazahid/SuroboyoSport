<?php

namespace App\Filament\Admin\Resources\Organizers\Pages;

use App\Filament\Admin\Resources\Organizers\OrganizerResource;
use Filament\Resources\Pages\ListRecords;

class ListOrganizers extends ListRecords
{
    protected static string $resource = OrganizerResource::class;

    public function getSubheading(): ?string
    {
        return 'Komunitas / EO yang mendaftar untuk membuat turnamen. Link pendaftaran: '.url('/penyelenggara/register');
    }
}
