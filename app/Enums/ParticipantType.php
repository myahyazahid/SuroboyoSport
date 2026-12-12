<?php

namespace App\Enums;

enum ParticipantType: string
{
    case Team = 'team';
    case Pair = 'pair';
    case Single = 'single';

    public function label(): string
    {
        return match ($this) {
            self::Team => 'Tim',
            self::Pair => 'Ganda (2 orang)',
            self::Single => 'Perorangan',
        };
    }

    /** Sebutan satu peserta, untuk teks seperti "16 tim". */
    public function unit(): string
    {
        return match ($this) {
            self::Team => 'tim',
            self::Pair => 'pasangan',
            self::Single => 'peserta',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
