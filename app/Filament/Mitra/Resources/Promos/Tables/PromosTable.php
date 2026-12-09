<?php

namespace App\Filament\Mitra\Resources\Promos\Tables;

use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Promo;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PromosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Promo')->searchable()
                    ->description(fn (Promo $record) => $record->hoursLabel()),
                TextColumn::make('discount_percent')->label('Diskon')->badge()->color('warning')
                    ->formatStateUsing(fn ($state) => "-{$state}%"),
                TextColumn::make('days')->label('Hari')
                    ->state(fn (Promo $record) => self::daysLabel($record->days ?? [])),
                TextColumn::make('court_ids')->label('Lapangan')
                    ->state(fn (Promo $record) => empty($record->court_ids)
                        ? 'Semua lapangan'
                        : Court::whereIn('id', $record->court_ids)->orderBy('sort')->pluck('name')->implode(', ')),
                TextColumn::make('starts_on')->label('Periode')
                    ->state(fn (Promo $record) => $record->starts_on->translatedFormat('d M Y').' – '.($record->ends_on?->translatedFormat('d M Y') ?? 'seterusnya')),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([EditAction::make()])
            ->emptyStateHeading('Belum ada promo jam sepi')
            ->emptyStateDescription('Contoh: diskon 20% hari kerja jam 10.00–15.00 supaya lapangan siang tetap terisi.');
    }

    /** @param list<int|string> $days */
    public static function daysLabel(array $days): string
    {
        $days = collect($days)->map(fn ($d) => (int) $d)->sort()->values()->all();

        return match ($days) {
            [1, 2, 3, 4, 5, 6, 7] => 'Setiap hari',
            [1, 2, 3, 4, 5] => 'Senin–Jumat',
            [6, 7] => 'Sabtu–Minggu',
            default => collect($days)->map(fn (int $d) => mb_substr(OperatingHour::DAYS[$d], 0, 3))->implode(', '),
        };
    }
}
