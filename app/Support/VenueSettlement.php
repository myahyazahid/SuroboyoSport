<?php

namespace App\Support;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;

/**
 * Hitungan settlement venue per periode Senin–Minggu (berdasarkan tanggal main).
 * Hanya booking online yang lunas: uangnya masuk ke rekening platform dulu.
 * Booking offline dibayar langsung ke venue, jadi tidak ikut settlement.
 */
class VenueSettlement
{
    /** @return array{start: CarbonImmutable, end: CarbonImmutable, bookings: int, gross: int, discount: int, commission: int, net: int} */
    public static function week(int $venueId, CarbonImmutable $anyDay): array
    {
        $start = $anyDay->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $end = $start->addDays(6);

        $row = Booking::where('venue_id', $venueId)
            ->where('status', BookingStatus::Paid)
            ->where('source', '!=', BookingSource::Offline)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('count(*) as bookings, coalesce(sum(court_price), 0) as gross, coalesce(sum(discount), 0) as discount, coalesce(sum(commission), 0) as commission')
            ->first();

        $gross = (int) $row->gross;
        $discount = (int) $row->discount;
        $commission = (int) $row->commission;

        return [
            'start' => $start,
            'end' => $end,
            'bookings' => (int) $row->bookings,
            'gross' => $gross,
            'discount' => $discount,
            'commission' => $commission,
            'net' => $gross - $discount - $commission,
        ];
    }

    public static function label(CarbonImmutable $start, CarbonImmutable $end): string
    {
        return $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y');
    }
}
