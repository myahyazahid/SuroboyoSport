<?php

namespace App\Providers\Filament\Concerns;

use App\Filament\Support\Auth\Login;
use App\Filament\Support\InitialsAvatarProvider;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

/**
 * Tampilan bersama panel admin & mitra: warna, font, logo, dan sinkron tema terang/gelap
 * dengan aplikasi pemain. Gaya detailnya ada di resources/css/filament/theme.css.
 */
trait AppliesSuroboyoTheme
{
    protected function applySuroboyoTheme(Panel $panel, string $label): Panel
    {
        return $panel
            ->colors([
                'primary' => Color::hex('#836EF9'),
                'gray' => self::violetGray(),
                'warning' => Color::hex('#FFB347'),
                'success' => Color::hex('#137A43'),
                'info' => Color::hex('#08708C'),
            ])
            ->font('Inter Variable', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/theme.css')
            ->brandName('Suroboyo Sport '.$label)
            ->brandLogo(fn (): View => view('filament.partials.brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('icons/favicon.svg').'?v=3')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->sidebarWidth('16rem')
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Light)
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): View => view('partials.theme-init', ['filament' => true]))
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): View => view('filament.partials.login-eyebrow'),
                scopes: Login::class,
            );
    }

    /**
     * Abu-abu bernuansa violet tipis (chroma rendah) supaya teks & garis senada dengan token, tapi tetap netral.
     *
     * @return array<int, string>
     */
    protected static function violetGray(): array
    {
        $steps = [
            50 => [0.985, 0.006], 100 => [0.967, 0.010], 200 => [0.925, 0.016], 300 => [0.870, 0.022],
            400 => [0.705, 0.035], 500 => [0.555, 0.045], 600 => [0.450, 0.050], 700 => [0.370, 0.055],
            800 => [0.280, 0.055], 900 => [0.210, 0.050], 950 => [0.150, 0.045],
        ];

        return array_map(fn (array $lc): string => sprintf('oklch(%.3f %.3f 290)', $lc[0], $lc[1]), $steps);
    }
}
