<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Partner = 'partner';
    case Player = 'player';
    case Organizer = 'organizer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Partner => 'Mitra venue',
            self::Player => 'Pemain',
            self::Organizer => 'Penyelenggara',
        };
    }
}
