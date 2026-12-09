<?php

namespace App\Filament\Mitra\Resources\Courts\Tables;

use App\Enums\Sport;
use App\Models\Court;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CourtsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('priceRules'))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label('Lapangan')->searchable()
                    ->description(fn (Court $record): ?string => $record->surface),
                TextColumn::make('sport')->label('Olahraga')->badge()
                    ->formatStateUsing(fn (Sport $state): string => $state->label()),
                TextColumn::make('base_price')->label('Harga dasar')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('price_rules_count')->label('Aturan harga'),
                IconColumn::make('is_active')->label('Bisa dibooking')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('Belum ada lapangan')
            ->emptyStateDescription('Tambahkan lapangan, jam buka, dan harga supaya slot muncul di aplikasi pemain.');
    }
}
