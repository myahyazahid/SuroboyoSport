<?php

namespace App\Filament\Admin\Resources\Tournaments;

use App\Enums\TournamentStatus;
use App\Filament\Admin\Resources\Tournaments\Pages\ListTournaments;
use App\Filament\Admin\Resources\Tournaments\Pages\ViewTournament;
use App\Filament\Shared\Tournaments\MatchesRelationManager;
use App\Filament\Shared\Tournaments\RegistrationsRelationManager;
use App\Filament\Shared\Tournaments\TournamentActions;
use App\Filament\Shared\Tournaments\TournamentInfolist;
use App\Filament\Shared\Tournaments\TournamentsTable;
use App\Models\Tournament;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Semua turnamen di platform: admin menayangkan, menolak, membatalkan, menandai unggulan. */
class TournamentResource extends Resource
{
    protected static ?string $model = Tournament::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Turnamen';

    protected static ?string $navigationLabel = 'Turnamen';

    protected static ?string $modelLabel = 'turnamen';

    protected static ?string $pluralModelLabel = 'turnamen';

    protected static ?string $slug = 'turnamen';

    protected static ?int $navigationSort = 50;

    public static function getEloquentQuery(): Builder
    {
        // Draf masih milik penyelenggara, admin baru melihat setelah diajukan.
        return parent::getEloquentQuery()->with(['venue', 'organizer'])->where('status', '!=', TournamentStatus::Draft);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return TournamentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TournamentsTable::configure($table, showFeatured: true)
            ->recordUrl(fn (Tournament $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
                TournamentActions::approve(),
                TournamentActions::reject(),
            ])
            ->emptyStateHeading('Belum ada turnamen diajukan');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Tournament::where('status', TournamentStatus::AwaitingApproval)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu ditayangkan';
    }

    public static function getRelations(): array
    {
        return [RegistrationsRelationManager::class, MatchesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTournaments::route('/'),
            'view' => ViewTournament::route('/{record}'),
        ];
    }
}
