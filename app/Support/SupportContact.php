<?php

namespace App\Support;

use App\Models\Setting;

/** Kontak bantuan pemain (chat admin di WhatsApp). Diatur admin di Pengaturan pembayaran. */
class SupportContact
{
    public const DEFAULT_HOURS = '08.00–22.00';

    /** Nomor WA admin (format 62xxx). Fallback ke WA_ADMIN_TARGET kalau isinya nomor, bukan ID grup. */
    public static function whatsapp(): ?string
    {
        return Phone::normalize(Setting::get('support.whatsapp'))
            ?? (str_contains((string) config('whatsapp.admin_target'), '@') ? null : Phone::normalize(config('whatsapp.admin_target')));
    }

    public static function hours(): string
    {
        return filled($hours = Setting::get('support.hours')) ? $hours : self::DEFAULT_HOURS;
    }

    /** Link wa.me dengan pesan pembuka. Null kalau nomor belum diisi. */
    public static function chatUrl(string $message = 'Halo admin Suroboyo Sport, saya mau tanya.'): ?string
    {
        $number = self::whatsapp();

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }
}
