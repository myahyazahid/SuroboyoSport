<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Ringkasan';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getSubheading(): ?string
    {
        return 'Pantau venue mitra, transaksi, dan settlement.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.admin.dashboard'),
        ]);
    }
}
