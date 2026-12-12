<?php

namespace App\Filament\Organizer\Resources\Tournaments;

use App\Enums\TournamentStatus;
use App\Filament\Organizer\Resources\Tournaments\Pages\CreateTournament;
use App\Filament\Organizer\Resources\Tournaments\Pages\EditTournament;
use App\Filament\Organizer\Resources\Tournaments\Pages\ListTournaments;
use App\Filament\Organizer\Resources\Tournaments\Pages\ViewTournament;
use App\Filament\Shared\Tournaments\MatchesRelationManager;
use App\Filament\Shared\Tournaments\RegistrationsRelationManager;
use App\Filament\Shared\Tournaments\TournamentActions;
use App\Filament\Shared\Tournaments\TournamentForm;
use App\Filament\Shared\Tournaments\TournamentInfolist;
use App\Filament\Shared\Tournaments\TournamentsTable;
use App\Models\Tournament;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Turnamen milik komunitas / EO yang sedang login. */
class TournamentResource extends Resource
{
    protected static ?string $model = Tournament::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Turnamen';

    protected static ?string $modelLabel = 'turnamen';

    protected static ?string $pluralModelLabel = 'turnamen';

    protected static ?string $slug = 'turnamen';

    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['venue', 'organizer'])
            ->where('organizer_id', auth()->user()?->organizer?->id ?? 0);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->organizer !== null;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof Tournament && $record->status->isEditable();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return TournamentForm::configure($schema, choosesVenue: true);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TournamentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TournamentsTable::configure($table, showOrganizer: false)
            ->recordUrl(fn (Tournament $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                TournamentActions::submit(),
            ])
            ->emptyStateHeading('Belum ada turnamen')
            ->emptyStateDescription('Pilih venue mitra, lapangan, dan tanggal. Venue akan diminta persetujuan sebelum turnamen tayang.');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', TournamentStatus::Rejected)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getRelations(): array
    {
        return [RegistrationsRelationManager::class, MatchesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTournaments::route('/'),
            'create' => CreateTournament::route('/buat'),
            'view' => ViewTournament::route('/{record}'),
            'edit' => EditTournament::route('/{record}/ubah'),
        ];
    }
}
