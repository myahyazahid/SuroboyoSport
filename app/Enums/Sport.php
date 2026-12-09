<?php

namespace App\Enums;

enum Sport: string
{
    case Futsal = 'futsal';
    case Badminton = 'badminton';
    case MiniSoccer = 'mini_soccer';
    case Padel = 'padel';

    public function label(): string
    {
        return match ($this) {
            self::Futsal => 'Futsal',
            self::Badminton => 'Badminton',
            self::MiniSoccer => 'Mini soccer',
            self::Padel => 'Padel',
        };
    }

    /** Warna thumbnail lapangan sebelum ada foto (docs/token.md 1.4). */
    public function color(): string
    {
        return match ($this) {
            self::Futsal => '#1F7A5A',
            self::Badminton => '#2F5DA8',
            self::Padel => '#7A4E1F',
            self::MiniSoccer => '#2D6A8F',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $sport) => [$sport->value => $sport->label()])->all();
    }
}
