<?php

namespace App\Filament\Admin\Resources\Venues\Tables;

use App\Models\Venue;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class VenuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['courts', 'staff']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Venue')->searchable()->sortable()->wrap()
                    ->description(fn (Venue $record): string => $record->address),
                TextColumn::make('district')->label('Kecamatan')->searchable()->sortable()->visibleFrom('lg'),
                TextColumn::make('courts_count')->label('Lapangan')->sortable(),
                TextColumn::make('staff_count')->label('Staf')->sortable()->visibleFrom('xl'),
                TextColumn::make('whatsapp')->label('WhatsApp')->toggleable()->visibleFrom('xl'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                Action::make('link')
                    ->label('Link venue')
                    ->icon('heroicon-o-link')
                    ->url(fn (Venue $record): string => $record->referralUrl())
                    ->openUrlInNewTab(),
                EditAction::make(),
            ]);
    }
}
