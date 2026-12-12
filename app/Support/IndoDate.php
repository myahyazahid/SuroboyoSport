<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Format tanggal Indonesia tanpa bergantung pada paket locale server. */
class IndoDate
{
    private const DAYS = [1 => 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    private const DAYS_LONG = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    private const MONTHS = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const MONTHS_LONG = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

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

    /** 11–17 Desember 2026, 28 Nov – 4 Des 2026, atau 28 Des 2026 – 3 Jan 2027 */
    public static function range(CarbonInterface $from, CarbonInterface $to): string
    {
        if ($from->year !== $to->year) {
            return sprintf('%d %s %d – %d %s %d', $from->day, self::month($from), $from->year, $to->day, self::month($to), $to->year);
        }

        if ($from->month !== $to->month) {
            return sprintf('%d %s – %d %s %d', $from->day, self::month($from), $to->day, self::month($to), $to->year);
        }

        return ($from->day === $to->day ? $from->day : $from->day.'–'.$to->day).' '.self::MONTHS_LONG[$to->month].' '.$to->year;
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
