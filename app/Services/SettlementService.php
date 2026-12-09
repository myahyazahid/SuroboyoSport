<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Settlement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Settlement mingguan: tiap Senin, booking online yang lunas dengan tanggal main Senin–Minggu
 * sebelumnya dikumpulkan per venue. Booking lama yang terlewat (mis. baru di-approve belakangan)
 * ikut masuk ke settlement berikutnya, jadi tidak ada booking yang tertinggal.
 */
class SettlementService
{
    public function __construct(private BookingNotifier $notifier) {}

    /** @return int jumlah settlement yang dibuat/diperbarui */
    public function generate(CarbonImmutable $anyDayInWeek): int
    {
        $start = $anyDayInWeek->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $end = $start->addDays(6);

        $venueIds = $this->eligible($end)->distinct()->pluck('venue_id');

        foreach ($venueIds as $venueId) {
            DB::transaction(function () use ($venueId, $start, $end): void {
                $settlement = Settlement::where('venue_id', $venueId)->whereDate('period_start', $start->toDateString())->lockForUpdate()->first()
                    ?? Settlement::create([
                        'venue_id' => $venueId, 'period_start' => $start, 'period_end' => $end,
                        'bookings_count' => 0, 'gross' => 0, 'discount' => 0, 'commission' => 0, 'net' => 0, 'status' => Settlement::PENDING,
                    ]);

                if ($settlement->isTransferred()) {
                    return; // Sudah dibayar; sisa booking akan masuk settlement minggu berikutnya.
                }

                $this->eligible($end)->where('venue_id', $venueId)->update(['settlement_id' => $settlement->id]);
                $this->recalculate($settlement);
            });
        }

        return $venueIds->count();
    }

    public function recalculate(Settlement $settlement): void
    {
        $row = $settlement->bookings()->reorder()->where('status', BookingStatus::Paid)
            ->selectRaw('count(*) as c, coalesce(sum(court_price), 0) as gross, coalesce(sum(discount), 0) as discount, coalesce(sum(commission), 0) as commission')
            ->first();

        $settlement->update([
            'bookings_count' => (int) $row->c,
            'gross' => (int) $row->gross,
            'discount' => (int) $row->discount,
            'commission' => (int) $row->commission,
            'net' => (int) $row->gross - (int) $row->discount - (int) $row->commission,
        ]);
    }

    public function markTransferred(Settlement $settlement, User $admin, string $proofPath, ?string $note = null): void
    {
        if ($settlement->isTransferred()) {
            throw new InvalidArgumentException('Settlement ini sudah ditandai ditransfer.');
        }

        $settlement->update([
            'status' => Settlement::TRANSFERRED,
            'transferred_at' => now(),
            'transferred_by' => $admin->id,
            'proof_path' => $proofPath,
            'note' => $note,
        ]);

        $this->notifier->settlementTransferred($settlement);
    }

    /** Booking online lunas yang belum masuk settlement, dengan tanggal main sampai $end. */
    private function eligible(CarbonImmutable $end)
    {
        return Booking::query()
            ->whereNull('settlement_id')
            ->where('status', BookingStatus::Paid)
            ->where('source', '!=', BookingSource::Offline)
            ->where('date', '<=', $end->toDateString());
    }
}
