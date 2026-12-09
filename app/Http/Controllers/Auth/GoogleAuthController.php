<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\PlayerAccountException;
use App\Http\Controllers\Controller;
use App\Services\PlayerAccountService;
use App\Support\PlayerAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/** Login pemain dengan Google (OAuth lewat Laravel Socialite). */
class GoogleAuthController extends Controller
{
    public function redirect(Request $request): SymfonyRedirect
    {
        abort_unless(PlayerAuth::googleEnabled(), 404);

        // Balik ke halaman asal setelah login (hanya path lokal, supaya tidak jadi open redirect).
        $back = (string) $request->query('kembali', '');
        if (str_starts_with($back, '/') && ! str_starts_with($back, '//')) {
            $request->session()->put('url.intended', url($back));
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, PlayerAccountService $accounts): RedirectResponse
    {
        abort_unless(PlayerAuth::googleEnabled(), 404);

        if ($request->filled('error')) {
            return redirect()->route('account')->with('auth_error', 'Login Google dibatalkan.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Login Google gagal: '.$e->getMessage());

            return redirect()->route('account')->with('auth_error', 'Login Google gagal. Coba lagi ya.');
        }

        try {
            $user = $accounts->fromGoogle($google);
        } catch (PlayerAccountException $e) {
            return redirect()->route('account')->with('auth_error', $e->getMessage());
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $claimed = $accounts->claimDeviceBookings($user, $request->session()->get('bookings', []));
        $claimed += $accounts->linkBookingsByPhone($user);
        if ($claimed > 0) {
            $request->session()->flash('account_notice', "{$claimed} booking dari perangkat ini sudah masuk ke akunmu.");
        }

        // Belum ada nomor WA terverifikasi: minta dulu di halaman akun.
        if (! $user->hasVerifiedPhone()) {
            return redirect()->route('account');
        }

        return redirect()->intended(route('bookings.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
