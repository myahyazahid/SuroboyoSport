<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Aksi staf venue dari papan jadwal: booking offline (walk-in / telepon), blokir slot,
 * batalkan keduanya, dan tandai pemain "sudah datang".
 */
class VenueBookingService
{
    public function __construct(private BookingService $bookings) {}

    /**
     * Booking yang dibayar langsung di venue: langsung lunas, tanpa biaya layanan & komisi.
     *
     * @param  list<int>  $hours
     */
    public function createOffline(User $staff, Court $court, CarbonInterface $date, array $hours, string $name, ?string $phone, ?string $note = null): Booking
    {
        return $this->store($staff, $court, $date, $hours, [
            'customer_name' => $name,
            'customer_phone' => (string) $phone,
            'note' => $note,
            'status' => BookingStatus::Paid,
            'paid_at' => now(),
        ], withPrice: true);
    }

    /**
     * Tutup slot supaya tidak bisa dibooking (perawatan, acara, dsb.).
     *
     * @param  list<int>  $hours
     */
    public function block(User $staff, Court $court, CarbonInterface $date, array $hours, string $reason): Booking
    {
        return $this->store($staff, $court, $date, $hours, [
            'customer_name' => 'Slot diblokir',
            'customer_phone' => '',
            'note' => $reason,
            'status' => BookingStatus::Blocked,
        ], withPrice: false);
    }

    /** Batalkan booking offline atau buka blokir. Booking online tidak bisa dibatalkan venue di sini. */
    public function cancel(User $staff, Booking $booking): void
    {
        $this->authorize($staff, $booking->venue_id);

        if ($booking->source !== BookingSource::Offline || ! in_array($booking->status, [BookingStatus::Paid, BookingStatus::Blocked], true)) {
            throw new InvalidArgumentException('Hanya booking offline atau blokir slot yang bisa dibatalkan dari jadwal.');
        }

        if ($booking->tournament_id) {
            throw new InvalidArgumentException('Slot ini dipakai turnamen. Batalkan lewat menu Turnamen.');
        }

        if ($booking->checked_in_at) {
            throw new InvalidArgumentException('Pemain sudah datang, booking tidak bisa dibatalkan.');
        }

        DB::transaction(function () use ($booking): void {
            $booking->slots()->delete();
            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
        });
    }

    public function checkIn(User $staff, Booking $booking): void
    {
        $this->authorize($staff, $booking->venue_id);
        $booking->refresh();

        if ($booking->checked_in_at) {
            throw new InvalidArgumentException("Booking {$booking->code} sudah ditandai datang jam {$booking->checked_in_at->format('H:i')}.");
        }

        if ($booking->status !== BookingStatus::Paid) {
            throw new InvalidArgumentException("Booking {$booking->code} belum lunas ({$booking->status->label()}).");
        }

        $booking->update(['checked_in_at' => now()]);
    }

    /** Cari booking venue ini dari kode yang diketik / hasil scan (boleh berupa link e-tiket). */
    public function find(User $staff, string $input): ?Booking
    {
        $input = trim($input);

        if (preg_match('~/tiket/([A-Za-z0-9]+)~', $input, $m)) {
            $booking = Booking::where('ticket_token', $m[1])->first();
        } else {
            $booking = Booking::where('code', strtoupper(preg_replace('/\s+/', '', $input)))->first();
        }

        return $booking && $booking->venue_id === $staff->venue_id && ! $booking->isBlock() ? $booking : null;
    }

    /**
     * @param  list<int>  $hours
     * @param  array<string, mixed>  $attributes
     */
    private function store(User $staff, Court $court, CarbonInterface $date, array $hours, array $attributes, bool $withPrice): Booking
    {
        $this->authorize($staff, $court->venue_id);

        $date = CarbonImmutable::parse($date->toDateString());
        $hours = $this->validateHours($court, $date, $hours);
        $this->bookings->releaseExpiredHolds();

        $prices = collect($hours)->mapWithKeys(fn (int $h) => [$h => $withPrice ? $court->priceAt($date, $h) : 0])->all();
        $courtPrice = array_sum($prices);

        try {
            return DB::transaction(function () use ($staff, $court, $date, $hours, $attributes, $prices, $courtPrice): Booking {
                $booking = Booking::create($attributes + [
                    'code' => Booking::newCode(),
                    'venue_id' => $court->venue_id,
                    'court_id' => $court->id,
                    'date' => $date->toDateString(),
                    'start_hour' => $hours[0],
                    'end_hour' => end($hours) + 1,
                    'source' => BookingSource::Offline,
                    'court_price' => $courtPrice,
                    'discount' => 0,
                    'service_fee' => 0,
                    'total' => $courtPrice,
                    'commission' => 0,
                    'created_by' => $staff->id,
                ]);

                foreach ($prices as $hour => $price) {
                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'court_id' => $court->id,
                        'date' => $date->toDateString(),
                        'start_hour' => $hour,
                        'price' => $price,
                    ]);
                }

                return $booking;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException('Sebagian jam itu sudah terisi. Muat ulang jadwal lalu pilih jam lain.');
        }
    }

    /**
     * Staf boleh mencatat jam yang sedang berjalan (walk-in) dan sampai 60 hari ke depan.
     *
     * @param  list<int>  $hours
     * @return list<int>
     */
    private function validateHours(Court $court, CarbonImmutable $date, array $hours): array
    {
        $hours = collect($hours)->map(fn ($h) => (int) $h)->unique()->sort()->values()->all();

        if ($hours === [] || $hours !== range($hours[0], $hours[0] + count($hours) - 1)) {
            throw new SlotUnavailableException('Pilih jam yang berurutan.');
        }

        if ($date->lt(today()) || $date->gt(today()->addDays((int) config('booking.venue_days_ahead')))) {
            throw new SlotUnavailableException('Tanggal ini di luar jangkauan jadwal.');
        }

        $open = $court->slotHoursOn($date);
        foreach ($hours as $hour) {
            if (! in_array($hour, $open, true) || $date->setTime($hour + 1, 0)->lte(now())) {
                throw new SlotUnavailableException(sprintf('Jam %02d:00 tidak tersedia.', $hour));
            }
        }

        return $hours;
    }

    private function authorize(User $staff, int $venueId): void
    {
        if ($staff->venue_id !== $venueId) {
            throw new InvalidArgumentException('Kamu tidak punya akses ke venue ini.');
        }
    }
}
