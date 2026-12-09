<?php

namespace App\Filament\Mitra\Resources\Courts;

use App\Filament\Mitra\Resources\Courts\Pages\CreateCourt;
use App\Filament\Mitra\Resources\Courts\Pages\EditCourt;
use App\Filament\Mitra\Resources\Courts\Pages\ListCourts;
use App\Filament\Mitra\Resources\Courts\Schemas\CourtForm;
use App\Filament\Mitra\Resources\Courts\Tables\CourtsTable;
use App\Models\Court;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Menu "Lapangan & Harga" di dashboard mitra. Staf hanya melihat lapangan venue-nya sendiri.
 */
class CourtResource extends Resource
{
    protected static ?string $model = Court::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Lapangan & Harga';

    protected static ?string $modelLabel = 'lapangan';

    protected static ?string $pluralModelLabel = 'lapangan';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('venue_id', auth()->user()?->venue_id);
    }

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->venue_id);
    }

    public static function form(Schema $schema): Schema
    {
        return CourtForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CourtsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourts::route('/'),
            'create' => CreateCourt::route('/create'),
            'edit' => EditCourt::route('/{record}/edit'),
        ];
    }
}
