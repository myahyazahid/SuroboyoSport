<?php

namespace App\Filament\Admin\Resources\TournamentRegistrations\Pages;

use App\Enums\RegistrationStatus;
use App\Filament\Admin\Resources\TournamentRegistrations\TournamentRegistrationResource;
use App\Models\TournamentRegistration;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTournamentRegistrations extends ListRecords
{
    protected static string $resource = TournamentRegistrationResource::class;

    public function getSubheading(): ?string
    {
        return 'Cocokkan bukti transfer pendaftaran turnamen dengan mutasi rekening. Pembayaran QRIS otomatis lunas sendiri.';
    }

    public function getTabs(): array
    {
        $waiting = TournamentRegistration::where('status', RegistrationStatus::AwaitingVerification)->count();

        return [
            'verify' => Tab::make('Perlu verifikasi')->badge($waiting ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', RegistrationStatus::AwaitingVerification)),
            'refund' => Tab::make('Perlu refund')->badge(TournamentRegistration::awaitingRefund()->count() ?: null)->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->awaitingRefund()),
            'refunded' => Tab::make('Sudah direfund')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', RegistrationStatus::Refunded)),
            'all' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return match (true) {
            TournamentRegistration::where('status', RegistrationStatus::AwaitingVerification)->exists() => 'verify',
            TournamentRegistration::awaitingRefund()->exists() => 'refund',
            default => 'all',
        };
    }
}
