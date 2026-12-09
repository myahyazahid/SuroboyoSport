<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Format tanggal Indonesia tanpa bergantung pada paket locale server. */
class IndoDate
{
    private const DAYS = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    private const DAYS_LONG = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    private const MONTHS = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function dayShort(CarbonInterface $date): string
    {
        return self::DAYS[$date->isoWeekday()];
    }

    public static function dayLong(CarbonInterface $date): string
    {
        return self::DAYS_LONG[$date->isoWeekday()];
    }

    public static function month(CarbonInterface $date): string
    {
        return self::MONTHS[$date->month];
    }

    /** Sab, 12 Des */
    public static function short(CarbonInterface $date): string
    {
        return self::dayShort($date).', '.$date->day.' '.self::month($date);
    }

    /** Sabtu, 12 Des 2026 */
    public static function long(CarbonInterface $date): string
    {
        return self::dayLong($date).', '.$date->day.' '.self::month($date).' '.$date->year;
    }
}
