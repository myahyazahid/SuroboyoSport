<?php

namespace App\Enums;

enum BookingSource: string
{
    /** Pemain datang dari link/QR khusus venue: pelanggan lama, komisi 0%. */
    case VenueLink = 'venue_link';

    /** Pemain menemukan venue lewat aplikasi: pelanggan baru, komisi 5%. */
    case Platform = 'platform';

    /** Dicatat manual oleh penjaga venue (walk-in / telepon): tanpa biaya. */
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::VenueLink => 'Link venue',
            self::Platform => 'Aplikasi',
            self::Offline => 'Offline',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Offline;
    }

    public function chargesCommission(): bool
    {
        return $this === self::Platform;
    }
}
