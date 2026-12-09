<?php

namespace App\Filament\Mitra\Resources\Promos\Pages;

use App\Filament\Mitra\Resources\Promos\PromoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPromos extends ListRecords
{
    protected static string $resource = PromoResource::class;

    public function getSubheading(): ?string
    {
        return 'Isi jam sepi dengan diskon. Slot promo tampil oranye di aplikasi pemain dan muncul di beranda "Promo jam sepi hari ini".';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat promo')];
    }
}
