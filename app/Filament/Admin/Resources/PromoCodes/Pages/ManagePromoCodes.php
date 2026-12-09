<?php

namespace App\Filament\Admin\Resources\PromoCodes\Pages;

use App\Filament\Admin\Resources\PromoCodes\PromoCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePromoCodes extends ManageRecords
{
    protected static string $resource = PromoCodeResource::class;

    public function getSubheading(): ?string
    {
        return 'Pemain mengetik kode di checkout. Potongan ditanggung platform, jadi bagian venue dan komisi tidak berubah.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat kode promo')];
    }
}
