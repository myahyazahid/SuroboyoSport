<?php

namespace App\Filament\Mitra\Resources\Tournaments;

use App\Enums\TournamentStatus;
use App\Filament\Mitra\Resources\Tournaments\Pages\CreateTournament;
use App\Filament\Mitra\Resources\Tournaments\Pages\EditTournament;
use App\Filament\Mitra\Resources\Tournaments\Pages\ListTournaments;
use App\Filament\Mitra\Resources\Tournaments\Pages\ViewTournament;
use App\Filament\Shared\Tournaments\MatchesRelationManager;
use App\Filament\Shared\Tournaments\RegistrationsRelationManager;
use App\Filament\Shared\Tournaments\TournamentActions;
use App\Filament\Shared\Tournaments\TournamentForm;
use App\Filament\Shared\Tournaments\TournamentInfolist;
use App\Filament\Shared\Tournaments\TournamentsTable;
use App\Models\Tournament;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Menu "Turnamen" mitra: permintaan pemakaian lapangan dari EO + turnamen milik venue sendiri.
 * Draf EO belum terlihat sampai diajukan.
 */
class TournamentResource extends Resource
{
    protected static ?string $model = Tournament::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Turnamen';

    protected static ?string $modelLabel = 'turnamen';

    protected static ?string $pluralModelLabel = 'turnamen';

    protected static ?string $slug = 'turnamen';

    protected static ?int $navigationSort = 35;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['venue', 'organizer'])
            ->where('venue_id', auth()->user()?->venue_id)
            ->where(fn (Builder $q) => $q->whereNull('organizer_id')->orWhere('status', '!=', TournamentStatus::Draft));
    }

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->venue_id);
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof Tournament && $record->isVenueRun() && $record->status->isEditable();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return TournamentForm::configure($schema, choosesVenue: false);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TournamentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TournamentsTable::configure($table, showVenue: false)
            ->recordUrl(fn (Tournament $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
                TournamentActions::venueApprove(),
                TournamentActions::venueReject(),
                EditAction::make(),
                self::submitAction(),
            ])
            ->emptyStateHeading('Belum ada turnamen')
            ->emptyStateDescription('Permintaan dari komunitas / EO akan muncul di sini. Kamu juga bisa membuat turnamen venue sendiri.');
    }

    /** Ajukan hanya untuk turnamen venue sendiri (draf EO diajukan oleh EO-nya). */
    public static function submitAction(): Action
    {
        return TournamentActions::submit()
            ->visible(fn (Tournament $record) => $record->isVenueRun() && $record->status->isEditable());
    }

    public static function cancelAction(): Action
    {
        return TournamentActions::cancel()
            ->visible(fn (Tournament $record) => $record->isVenueRun()
                && in_array($record->status, [TournamentStatus::Draft, TournamentStatus::AwaitingApproval, TournamentStatus::Rejected], true));
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->where('status', TournamentStatus::AwaitingVenue)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Permintaan EO menunggu tanggapan';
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
