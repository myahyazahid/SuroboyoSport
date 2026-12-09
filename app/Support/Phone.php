<?php

namespace App\Support;

class Phone
{
    /** Ubah nomor WA Indonesia ke format 62xxxx. Null kalau tidak valid. */
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $input);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return preg_match('/^628\d{7,12}$/', $digits) ? $digits : null;
    }

    /** Tampilkan 6281234567890 sebagai 0812-3456-7890. */
    public static function display(?string $normalized): string
    {
        if (blank($normalized)) {
            return '–';
        }

        $local = '0'.substr($normalized, 2);

        return trim(implode('-', [substr($local, 0, 4), substr($local, 4, 4), substr($local, 8)]), '-');
    }
}
