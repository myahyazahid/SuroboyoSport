<?php

namespace App\Filament\Admin\Resources\Settlements\Pages;

use App\Filament\Admin\Resources\Settlements\SettlementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSettlement extends ViewRecord
{
    protected static string $resource = SettlementResource::class;

    public function getTitle(): string
    {
        return 'Settlement '.$this->record->venue->name;
    }

    protected function getHeaderActions(): array
    {
        return [SettlementResource::markTransferredAction()->after(fn () => $this->refreshFormData([]))];
    }
}
