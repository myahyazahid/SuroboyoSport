<?php

namespace App\Providers\Filament;

use App\Filament\Organizer\Auth\Register;
use App\Filament\Organizer\Pages\Dashboard;
use App\Filament\Organizer\Pages\OrganizerProfile;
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

/** Panel /penyelenggara untuk komunitas / EO yang membuat turnamen di venue mitra. */
class OrganizerPanelProvider extends PanelProvider
{
    use AppliesSuroboyoTheme;

    public function panel(Panel $panel): Panel
    {
        return $this->applySuroboyoTheme($panel, label: 'Penyelenggara')
            ->id('penyelenggara')
            ->path('penyelenggara')
            ->login(Login::class)
            ->registration(Register::class)
            ->profile()
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->userMenuItems([
                Action::make('organizerProfile')->label('Profil penyelenggara')->icon('heroicon-o-user-group')
                    ->url(fn (): string => OrganizerProfile::getUrl()),
            ])
            ->discoverResources(in: app_path('Filament/Organizer/Resources'), for: 'App\Filament\Organizer\Resources')
            ->discoverPages(in: app_path('Filament/Organizer/Pages'), for: 'App\Filament\Organizer\Pages')
            ->pages([
                Dashboard::class,
            ])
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
