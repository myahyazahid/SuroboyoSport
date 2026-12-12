<?php

namespace App\Filament\Mitra\Resources\Tournaments\Pages;

use App\Enums\TournamentStatus;
use App\Filament\Mitra\Resources\Tournaments\TournamentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTournaments extends ListRecords
{
    protected static string $resource = TournamentResource::class;

    public function getSubheading(): ?string
    {
        return 'Setujui permintaan komunitas / EO yang ingin memakai lapangan, atau buat turnamen venue sendiri. Lapangan otomatis ditutup di Jadwal.';
    }

    public function getTabs(): array
    {
        $requests = TournamentResource::getEloquentQuery()->where('status', TournamentStatus::AwaitingVenue)->count();

        return [
            'requests' => Tab::make('Permintaan EO')
                ->badge($requests ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TournamentStatus::AwaitingVenue)),
            'own' => Tab::make('Turnamen venue')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('organizer_id')),
            'all' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return TournamentResource::getEloquentQuery()->where('status', TournamentStatus::AwaitingVenue)->exists() ? 'requests' : 'all';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat turnamen venue')];
    }
}
