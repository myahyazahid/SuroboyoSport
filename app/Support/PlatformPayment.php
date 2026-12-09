<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Rekening & QRIS statis milik platform, diatur admin di panel (Pengaturan pembayaran). */
class PlatformPayment
{
    public const KEYS = ['payment.bank_name', 'payment.account_number', 'payment.account_name', 'payment.qris_path', 'payment.note'];

    public static function bankName(): ?string
    {
        return Setting::get('payment.bank_name');
    }

    public static function accountNumber(): ?string
    {
        return Setting::get('payment.account_number');
    }

    public static function accountName(): ?string
    {
        return Setting::get('payment.account_name');
    }

    public static function note(): ?string
    {
        return Setting::get('payment.note');
    }

    public static function qrisUrl(): ?string
    {
        $path = Setting::get('payment.qris_path');

        return $path ? Storage::disk('public')->url($path) : null;
    }

    public static function hasBank(): bool
    {
        return filled(self::bankName()) && filled(self::accountNumber());
    }

    public static function isConfigured(): bool
    {
        return self::hasBank() || filled(self::qrisUrl());
    }
}
