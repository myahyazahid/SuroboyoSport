<?php

namespace App\Filament\Mitra\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Beranda';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getSubheading(): ?string
    {
        return 'Ringkasan venue kamu hari ini.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.mitra.dashboard'),
        ]);
    }
}
