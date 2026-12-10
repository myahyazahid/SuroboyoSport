<?php

namespace App\Filament\Organizer\Resources\Tournaments\Pages;

use App\Filament\Organizer\Resources\Tournaments\TournamentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTournaments extends ListRecords
{
    protected static string $resource = TournamentResource::class;

    public function getSubheading(): ?string
    {
        return 'Alurnya: susun draf → ajukan → venue setuju & pasang harga sewa → admin tayangkan → pendaftaran dibuka.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat turnamen')];
    }
}
