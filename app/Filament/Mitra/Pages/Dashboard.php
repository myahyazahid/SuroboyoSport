<?php

namespace App\Filament\Mitra\Pages;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Filament\Mitra\Concerns\ManagesVenueBookings;
use App\Models\BookingSlot;
use App\Support\VenueSchedule;
use App\Support\VenueSettlement;
use Carbon\CarbonImmutable;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    use ManagesVenueBookings;

    protected static ?string $title = 'Beranda';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getSubheading(): ?string
    {
        return 'Ringkasan venue kamu hari ini.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.mitra.dashboard')->viewData(fn () => $this->stats()),
        ]);
    }

    /** @return array<string, mixed> */
    private function stats(): array
    {
        $venue = auth()->user()?->venue;

        if (! $venue) {
            return ['venue' => null];
        }

        $today = new VenueSchedule($venue, CarbonImmutable::today());
        $bookings = $today->bookings->reject->isBlock()->load('court');
        $occupancy = $today->occupancy();

        $week = collect(range(6, 0))->map(function (int $ago) use ($venue, $today) {
            $day = CarbonImmutable::today()->subDays($ago);
            $o = $ago === 0 ? $today->occupancy() : (new VenueSchedule($venue, $day))->occupancy();

            return ['day' => $day, 'booked' => $o['booked'], 'open' => $o['open'], 'pct' => $o['open'] ? (int) round($o['booked'] / $o['open'] * 100) : 0];
        });

        $settlement = VenueSettlement::week($venue->id, CarbonImmutable::today());
        $promoHours = BookingSlot::query()
            ->join('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
            ->where('bookings.venue_id', $venue->id)
            ->where('bookings.status', BookingStatus::Paid)
            ->where('booking_slots.discount', '>', 0)
            ->whereBetween('booking_slots.date', [$settlement['start']->toDateString(), $settlement['end']->toDateString()])
            ->count();

        return [
            'venue' => $venue,
            'bookings' => $bookings,
            'paidToday' => $bookings->where('status', BookingStatus::Paid),
            'checkedIn' => $bookings->whereNotNull('checked_in_at')->count(),
            'onlineToday' => $bookings->where('source', '!=', BookingSource::Offline)->count(),
            'occupancy' => $occupancy,
            'week' => $week,
            'settlement' => $settlement,
            'promoHours' => $promoHours,
        ];
    }
}
