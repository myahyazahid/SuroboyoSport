<?php

namespace App\Support;

class Money
{
    /** Format rupiah gaya Indonesia: Rp120.000 */
    public static function rupiah(?int $amount): string
    {
        return 'Rp'.number_format((int) $amount, 0, ',', '.');
    }
}
