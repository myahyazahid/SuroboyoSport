<?php

namespace App\Enums;

enum TournamentFormat: string
{
    case Knockout = 'knockout';
    case GroupKnockout = 'group_knockout';
    case RoundRobin = 'round_robin';

    public function label(): string
    {
        return match ($this) {
            self::Knockout => 'Sistem gugur',
            self::GroupKnockout => 'Fase grup + gugur',
            self::RoundRobin => 'Setengah kompetisi',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Knockout => 'Kalah sekali langsung gugur.',
            self::GroupKnockout => 'Peserta dibagi ke grup, juara grup lanjut ke babak gugur.',
            self::RoundRobin => 'Semua peserta saling bertemu sekali, juara dari klasemen.',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
