<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\PlayerAccountException;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Contracts\User as SocialUser;

/**
 * Akun pemain: dibuat dari login Google, lalu nomor WA dibuktikan lewat kode OTP via WhatsApp.
 * Booking lama hanya ditautkan berdasarkan nomor yang SUDAH terverifikasi, supaya orang tidak
 * bisa mengklaim booking orang lain hanya dengan mengetik nomornya.
 */
class PlayerAccountService
{
    public const OTP_MINUTES = 10;

    public const OTP_MAX_ATTEMPTS = 5;

    public function __construct(private BookingNotifier $notifier) {}

    /** @throws PlayerAccountException */
    public function fromGoogle(SocialUser $google): User
    {
        $email = strtolower((string) $google->getEmail());
        if ($email === '') {
            throw new PlayerAccountException('Akun Google kamu tidak membagikan email. Coba akun Google lain.');
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $email)->first();

        // Email yang sudah dipakai akun mitra/admin tidak boleh dijadikan akun pemain.
        if ($user && ! $user->isPlayer()) {
            throw new PlayerAccountException('Email ini terdaftar sebagai akun mitra/admin. Masuk lewat dashboard mitra, atau pakai akun Google lain untuk booking.');
        }

        $user ??= new User(['role' => UserRole::Player, 'email' => $email]);
        $user->fill([
            'google_id' => $google->getId(),
            'name' => $user->name ?: ($google->getName() ?: str($email)->before('@')->toString()),
            'avatar_url' => $google->getAvatar(),
        ]);
        $user->email_verified_at ??= now(); // Google sudah memverifikasi email.
        $user->save();

        return $user;
    }

    /**
     * Booking yang dibuat dari perangkat ini sebelum login (tersimpan di sesi) jadi milik akun.
     *
     * @param  list<string>  $codes
     */
    public function claimDeviceBookings(User $user, array $codes): int
    {
        if (! $codes) {
            return 0;
        }

        return Booking::whereIn('code', $codes)->whereNull('user_id')->update(['user_id' => $user->id]);
    }

    /** @throws PlayerAccountException */
    public function sendOtp(User $user, string $phone): void
    {
        $owner = User::where('phone', $phone)->whereKeyNot($user->id)->whereNotNull('phone_verified_at')->exists();
        if ($owner) {
            throw new PlayerAccountException('Nomor ini sudah terhubung ke akun lain.');
        }

        $key = 'otp-send:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw new PlayerAccountException("Terlalu sering minta kode. Coba lagi {$minutes} menit lagi.");
        }
        RateLimiter::hit($key, 15 * 60);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->otpKey($user), [
            'phone' => $phone,
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(self::OTP_MINUTES));

        $this->notifier->phoneOtp($phone, $code, self::OTP_MINUTES);
    }

    public function pendingPhone(User $user): ?string
    {
        return Cache::get($this->otpKey($user))['phone'] ?? null;
    }

    public function cancelOtp(User $user): void
    {
        Cache::forget($this->otpKey($user));
    }

    /**
     * Cocokkan kode, simpan nomor, lalu tautkan booking tamu dengan nomor yang sama.
     *
     * @return int jumlah booking lama yang ditautkan
     *
     * @throws PlayerAccountException
     */
    public function verifyOtp(User $user, string $code): int
    {
        $pending = Cache::get($this->otpKey($user));
        if (! $pending) {
            throw new PlayerAccountException('Kode sudah kedaluwarsa. Minta kode baru ya.');
        }

        if (! Hash::check(trim($code), $pending['hash'])) {
            $pending['attempts']++;
            if ($pending['attempts'] >= self::OTP_MAX_ATTEMPTS) {
                $this->cancelOtp($user);
                throw new PlayerAccountException('Kode salah terlalu banyak. Minta kode baru ya.');
            }
            Cache::put($this->otpKey($user), $pending, now()->addMinutes(self::OTP_MINUTES));
            throw new PlayerAccountException('Kode salah. Cek lagi pesan WhatsApp-nya.');
        }

        $this->cancelOtp($user);

        if (User::where('phone', $pending['phone'])->whereKeyNot($user->id)->whereNotNull('phone_verified_at')->exists()) {
            throw new PlayerAccountException('Nomor ini sudah terhubung ke akun lain.');
        }

        // Nomor yang dulu diklaim akun lain tapi tidak pernah diverifikasi dilepas.
        User::where('phone', $pending['phone'])->whereKeyNot($user->id)->update(['phone' => null]);

        $user->forceFill(['phone' => $pending['phone'], 'phone_verified_at' => now()])->save();

        return $this->linkBookingsByPhone($user);
    }

    public function linkBookingsByPhone(User $user): int
    {
        if (! $user->hasVerifiedPhone()) {
            return 0;
        }

        return Booking::where('customer_phone', $user->phone)->whereNull('user_id')->update(['user_id' => $user->id]);
    }

    private function otpKey(User $user): string
    {
        return 'phone-otp:'.$user->id;
    }
}
