<?php

namespace App\Filament\Mitra\Resources\Promos;

use App\Filament\Mitra\Resources\Promos\Pages\CreatePromo;
use App\Filament\Mitra\Resources\Promos\Pages\EditPromo;
use App\Filament\Mitra\Resources\Promos\Pages\ListPromos;
use App\Filament\Mitra\Resources\Promos\Schemas\PromoForm;
use App\Filament\Mitra\Resources\Promos\Tables\PromosTable;
use App\Models\Promo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Menu "Promo": diskon jam sepi yang tampil oranye di grid slot pemain. */
class PromoResource extends Resource
{
    protected static ?string $model = Promo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $navigationLabel = 'Promo';

    protected static ?string $modelLabel = 'promo jam sepi';

    protected static ?string $pluralModelLabel = 'promo jam sepi';

    protected static ?string $slug = 'promo';

    protected static ?int $navigationSort = 30;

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
        return PromoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PromosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromos::route('/'),
            'create' => CreatePromo::route('/create'),
            'edit' => EditPromo::route('/{record}/edit'),
        ];
    }
}
