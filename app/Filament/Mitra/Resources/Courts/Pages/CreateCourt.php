<?php

namespace App\Filament\Mitra\Resources\Courts\Pages;

use App\Filament\Mitra\Resources\Courts\CourtResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourt extends CreateRecord
{
    protected static string $resource = CourtResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['venue_id'] = auth()->user()->venue_id;

        return $data;
    }
}
