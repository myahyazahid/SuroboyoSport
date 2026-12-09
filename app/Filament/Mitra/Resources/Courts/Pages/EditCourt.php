<?php

namespace App\Filament\Mitra\Resources\Courts\Pages;

use App\Filament\Mitra\Resources\Courts\CourtResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourt extends EditRecord
{
    protected static string $resource = CourtResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
