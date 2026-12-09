<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\Payments\QrisGateway;

/** Metode bayar yang aktif. Dinyalakan/dimatikan admin di Pengaturan pembayaran. */
class PaymentMethods
{
    public static function gateway(): ?QrisGateway
    {
        return app(QrisGateway::class);
    }

    /** Gateway sudah dikonfigurasi di .env (terlepas dari saklar admin). */
    public static function gatewayConfigured(): bool
    {
        return self::gateway() !== null;
    }

    public static function qrisEnabled(): bool
    {
        return self::gatewayConfigured() && Setting::get('payment.gateway_enabled', '1') === '1';
    }

    /** Transfer manual tetap jadi cadangan kalau QRIS otomatis tidak tersedia. */
    public static function manualEnabled(): bool
    {
        return Setting::get('payment.manual_enabled', '1') === '1' || ! self::qrisEnabled();
    }

    public static function both(): bool
    {
        return self::qrisEnabled() && self::manualEnabled();
    }

    /** Hanya untuk lokal: tombol simulasi bayar di halaman booking. */
    public static function canSimulate(): bool
    {
        return config('payment.gateway') === 'fake' && ! app()->isProduction();
    }
}
