<?php

namespace App\Filament\Shared\Tournaments;

use App\Enums\Sport;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Support\Money;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TournamentsTable
{
    public static function configure(Table $table, bool $showVenue = true, bool $showOrganizer = true, bool $showFeatured = false): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns(array_values(array_filter([
                TextColumn::make('title')->label('Turnamen')->searchable()->weight('semibold')
                    ->description(fn (Tournament $record) => $record->sport->label().' · '.$record->participantLabel()),
                $showVenue ? TextColumn::make('venue.name')->label('Venue')->toggleable() : null,
                $showOrganizer ? TextColumn::make('organizer_name')->label('Penyelenggara')
                    ->state(fn (Tournament $record) => $record->isVenueRun() ? 'Venue' : $record->organizer?->name) : null,
                TextColumn::make('starts_on')->label('Tanggal')->sortable()
                    ->state(fn (Tournament $record) => $record->dateLabel()),
                TextColumn::make('entry_fee')->label('Biaya daftar')
                    ->formatStateUsing(fn ($state) => $state ? Money::rupiah($state) : 'Gratis')->toggleable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (TournamentStatus $state) => $state->label())
                    ->color(fn (TournamentStatus $state) => $state->color()),
                $showFeatured ? IconColumn::make('is_featured')->label('Unggulan')->boolean()
                    ->trueIcon('heroicon-s-star')->falseIcon('heroicon-o-minus')->trueColor('warning') : null,
            ])))
            ->filters([
                SelectFilter::make('status')->label('Status')->options(TournamentStatus::options()),
                SelectFilter::make('sport')->label('Cabang')->options(Sport::options()),
            ]);
    }
}
