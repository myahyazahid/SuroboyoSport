<?php

namespace App\Enums;

enum MatchStatus: string
{
    /** Menunggu peserta (pemenang babak sebelumnya) atau belum dimainkan. */
    case Pending = 'pending';
    case Finished = 'finished';
    /** Lawan kosong: peserta langsung lolos. */
    case Bye = 'bye';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum main',
            self::Finished => 'Selesai',
            self::Bye => 'Lolos (bye)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Finished => 'success',
            self::Bye => 'info',
        };
    }
}
