<?php

namespace App\Filament\Mitra\Pages;

use App\Support\VenueSettlement;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Ringkasan uang booking online yang akan ditransfer ke venue tiap minggu. */
class Settlement extends Page
{
    protected string $view = 'filament.mitra.pages.settlement';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Settlement';

    protected static ?string $title = 'Settlement';

    protected static ?string $slug = 'settlement';

    protected static ?int $navigationSort = 50;

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->venue_id);
    }

    public function getSubheading(): ?string
    {
        return 'Uang booking online dikumpulkan di rekening Suroboyo Sport, lalu ditransfer ke venue setiap Senin untuk periode Senin–Minggu sebelumnya (berdasarkan tanggal main).';
    }

    protected function getViewData(): array
    {
        $venueId = auth()->user()->venue_id;

        return [
            'weeks' => collect(range(0, 7))
                ->map(fn (int $i) => VenueSettlement::week($venueId, CarbonImmutable::today()->subWeeks($i)))
                ->all(),
            'venue' => auth()->user()->venue,
        ];
    }
}
