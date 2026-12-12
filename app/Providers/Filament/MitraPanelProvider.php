<?php

namespace App\Providers\Filament;

use App\Filament\Mitra\Pages\Dashboard;
use App\Filament\Mitra\Pages\VenueSettings;
use App\Filament\Support\Auth\Login;
use App\Providers\Filament\Concerns\AppliesSuroboyoTheme;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class MitraPanelProvider extends PanelProvider
{
    use AppliesSuroboyoTheme;

    public function panel(Panel $panel): Panel
    {
        return $this->applySuroboyoTheme($panel, label: 'Mitra')
            ->id('mitra')
            ->path('mitra')
            ->login(Login::class)
            ->profile()
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            // Menu samping dibatasi ke pekerjaan harian; profil venue ada di menu akun.
            ->userMenuItems([
                Action::make('venueSettings')->label('Pengaturan venue')->icon('heroicon-o-cog-6-tooth')
                    ->url(fn (): string => VenueSettings::getUrl())
                    ->visible(fn (): bool => VenueSettings::canAccess()),
            ])
            ->discoverResources(in: app_path('Filament/Mitra/Resources'), for: 'App\Filament\Mitra\Resources')
            ->discoverPages(in: app_path('Filament/Mitra/Pages'), for: 'App\Filament\Mitra\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Mitra/Widgets'), for: 'App\Filament\Mitra\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
