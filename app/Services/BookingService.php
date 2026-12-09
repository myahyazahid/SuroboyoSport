<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Promo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    use DetectsConcurrencyErrors;

    /**
     * Lepas semua hold yang sudah lewat batas waktu: status jadi kedaluwarsa dan slotnya dibebaskan.
     * Dipanggil scheduler tiap menit, dan juga sebelum cek ketersediaan / membuat booking
     * supaya slot tidak tertahan walau scheduler terlambat.
     */
    public function releaseExpiredHolds(): int
    {
        $ids = Booking::where('status', BookingStatus::AwaitingPayment)
            ->where('expires_at', '<=', now())
            ->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($ids): void {
            BookingSlot::whereIn('booking_id', $ids)->delete();
            Booking::whereIn('id', $ids)->update(['status' => BookingStatus::Expired, 'updated_at' => now()]);
            Payment::whereIn('booking_id', $ids)->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Void, 'updated_at' => now()]);
        });

        return $ids->count();
    }

    /**
     * Jam mulai yang sudah dipegang booking lain di lapangan & tanggal ini.
     *
     * @return Collection<int, int>
     */
    public function takenHours(Court $court, CarbonInterface $date): Collection
    {
        return BookingSlot::where('court_id', $court->id)
            ->where('date', $date->toDateString())
            ->pluck('start_hour');
    }

    /** Jam yang sudah lewat tidak bisa dibooking lagi (slot jam sekarang juga ditutup). */
    public function isPast(CarbonInterface $date, int $hour): bool
    {
        return $date->copy()->setTime($hour, 0)->lte(now());
    }

    /**
     * Promo jam sepi venue yang berjalan di tanggal ini.
     *
     * @return Collection<int, Promo>
     */
    public function promosOn(Court $court, CarbonInterface $date): Collection
    {
        return Promo::where('venue_id', $court->venue_id)->runningOn($date)->get();
    }

    /**
     * Rincian harga untuk jam-jam yang dipilih. Promo jam sepi hanya berlaku untuk booking online.
     *
     * @param  list<int>  $hours
     * @return array{slots: array<int, int>, discounts: array<int, int>, court_price: int, discount: int, service_fee: int, total: int, commission: int}
     */
    public function quote(Court $court, CarbonInterface $date, array $hours, BookingSource $source): array
    {
        $promos = $source->isOnline() ? $this->promosOn($court, $date) : collect();
        $slots = collect($hours)->mapWithKeys(fn (int $h) => [$h => $court->priceAt($date, $h)])->all();
        $discounts = collect($slots)->map(fn (int $price, int $h) => Promo::bestFor($promos, $court->id, $date, $h)?->discountFor($price) ?? 0)->all();
        $courtPrice = array_sum($slots);
        $discount = array_sum($discounts); // Kode promo komunitas menyusul di Tahap 7.
        $serviceFee = $source->isOnline() ? (int) config('booking.service_fee') : 0;
        $commission = $source->chargesCommission()
            ? (int) round(($courtPrice - $discount) * (float) config('booking.commission_rate'))
            : 0;

        return [
            'slots' => $slots,
            'discounts' => $discounts,
            'court_price' => $courtPrice,
            'discount' => $discount,
            'service_fee' => $serviceFee,
            'total' => $courtPrice - $discount + $serviceFee,
            'commission' => $commission,
        ];
    }

    /**
     * Buat booking dan kunci slotnya. Kalau ada jam yang barusan diambil orang lain,
     * unique key di booking_slots menolak insert dan seluruh transaksi dibatalkan.
     *
     * @param  list<int>  $hours
     *
     * @throws SlotUnavailableException
     */
    public function create(Court $court, CarbonInterface $date, array $hours, string $name, string $phone, BookingSource $source): Booking
    {
        $date = CarbonImmutable::parse($date->toDateString());
        $hours = $this->validateHours($court, $date, $hours);

        $this->releaseExpiredHolds();

        $quote = $this->quote($court, $date, $hours, $source);
        $code = Booking::newCode(); // Dibuat di luar transaksi: transaksi cukup berisi insert saja.
        $uniqueCode = $this->pickUniqueCode($quote['total']);

        try {
            return DB::transaction(function () use ($court, $date, $hours, $name, $phone, $source, $quote, $code, $uniqueCode): Booking {
                $booking = Booking::create([
                    'code' => $code,
                    'venue_id' => $court->venue_id,
                    'court_id' => $court->id,
                    'date' => $date->toDateString(),
                    'start_hour' => $hours[0],
                    'end_hour' => end($hours) + 1,
                    'customer_name' => $name,
                    'customer_phone' => $phone,
                    'source' => $source,
                    'status' => BookingStatus::AwaitingPayment,
                    'court_price' => $quote['court_price'],
                    'discount' => $quote['discount'],
                    'service_fee' => $quote['service_fee'],
                    'total' => $quote['total'],
                    'commission' => $quote['commission'],
                    'expires_at' => now()->addMinutes((int) config('booking.hold_minutes')),
                ]);

                foreach ($quote['slots'] as $hour => $price) {
                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'court_id' => $court->id,
                        'date' => $date->toDateString(),
                        'start_hour' => $hour,
                        'price' => $price,
                        'discount' => $quote['discounts'][$hour] ?? 0,
                    ]);
                }

                $booking->payments()->create([
                    'method' => PaymentMethod::Manual,
                    'status' => PaymentStatus::Pending,
                    'amount' => $quote['total'] + $uniqueCode,
                    'unique_code' => $uniqueCode,
                ]);

                return $booking;
            }, attempts: 3); // Diulang otomatis kalau kena deadlock/lock saat ramai.
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException('Maaf, slot ini baru saja diambil orang lain. Pilih jam lain ya.');
        } catch (QueryException $e) {
            // Masih terkunci setelah 3 percobaan (hanya terjadi saat sangat ramai).
            if ($this->causedByConcurrencyError($e)) {
                throw new SlotUnavailableException('Banyak yang sedang booking jam ini. Coba lagi sebentar ya.');
            }

            throw $e;
        }
    }

    /**
     * Kode unik untuk nominal transfer. Diusahakan tidak ada dua pembayaran aktif dengan
     * nominal yang sama, supaya satu mutasi rekening hanya cocok dengan satu booking.
     */
    public function pickUniqueCode(int $total): int
    {
        $max = (int) config('booking.unique_code_max');
        $used = Payment::whereIn('status', [PaymentStatus::Pending, PaymentStatus::Submitted])
            ->whereBetween('amount', [$total + 1, $total + $max])
            ->pluck('amount')->map(fn (int $amount) => $amount - $total)->all();
        $free = array_values(array_diff(range(1, $max), $used));

        return $free ? $free[array_rand($free)] : random_int(1, $max);
    }

    /** Pemain membatalkan sendiri selagi belum membayar. */
    public function cancel(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::AwaitingPayment) {
            throw new InvalidArgumentException('Booking ini sudah tidak bisa dibatalkan.');
        }

        DB::transaction(function () use ($booking): void {
            $booking->slots()->delete();
            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
            $booking->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);
        });
    }

    /**
     * @param  list<int>  $hours
     * @return list<int> jam terurut
     *
     * @throws SlotUnavailableException
     */
    private function validateHours(Court $court, CarbonImmutable $date, array $hours): array
    {
        $hours = collect($hours)->map(fn ($h) => (int) $h)->unique()->sort()->values()->all();
        $max = (int) config('booking.max_hours');

        if ($hours === [] || count($hours) > $max) {
            throw new SlotUnavailableException("Pilih 1 sampai $max jam.");
        }

        if ($hours !== range($hours[0], $hours[0] + count($hours) - 1)) {
            throw new SlotUnavailableException('Jam yang dipilih harus berurutan.');
        }

        $lastDay = today()->addDays((int) config('booking.days_ahead') - 1);
        if ($date->lt(today()) || $date->gt($lastDay)) {
            throw new SlotUnavailableException('Tanggal ini belum bisa dibooking.');
        }

        $open = $court->slotHoursOn($date);
        foreach ($hours as $hour) {
            if (! in_array($hour, $open, true) || $this->isPast($date, $hour)) {
                throw new SlotUnavailableException(sprintf('Jam %02d:00 tidak tersedia.', $hour));
            }
        }

        return $hours;
    }
}
