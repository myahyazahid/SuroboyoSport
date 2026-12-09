<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Manual = 'manual';
    case Gateway = 'gateway';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Transfer / QRIS manual',
            self::Gateway => 'QRIS otomatis',
        };
    }
}
