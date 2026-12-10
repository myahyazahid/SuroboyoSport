<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\OrganizerStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\TournamentException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Organizer;
use App\Models\Tournament;
use App\Models\User;
use App\Support\IndoDate;
use App\Support\TournamentNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Alur persetujuan turnamen:
 *  - EO:    draf → ajukan → venue setuju (lapangan ditutup) → admin tayangkan.
 *  - Venue: draf → ajukan (lapangan langsung ditutup) → admin tayangkan.
 * Ditolak di mana pun → lapangan dilepas, penyelenggara bisa memperbaiki lalu mengajukan lagi.
 */
class TournamentService
{
    public function __construct(
        private BookingService $bookings,
        private TournamentNotifier $notifier,
    ) {}

    public function submit(User $actor, Tournament $tournament): Tournament
    {
        $this->authorizeOwner($actor, $tournament);

        if (! $tournament->status->isEditable()) {
            throw new TournamentException('Turnamen ini sudah diajukan.');
        }

        if ($tournament->organizer && ! $tournament->organizer->isVerified()) {
            throw new TournamentException('Akun penyelenggara belum diverifikasi admin.');
        }

        $this->validateSchedule($tournament);

        if ($tournament->isVenueRun()) {
            DB::transaction(function () use ($actor, $tournament): void {
                $this->blockCourts($actor, $tournament);
                $tournament->update([
                    'status' => TournamentStatus::AwaitingApproval,
                    'submitted_at' => now(),
                    'rejection_note' => null,
                ]);
            });
            $this->notifier->awaitingAdmin($tournament);
        } else {
            $tournament->update([
                'status' => TournamentStatus::AwaitingVenue,
                'submitted_at' => now(),
                'rejection_note' => null,
                'venue_note' => null,
                'venue_rent' => 0,
            ]);
            $this->notifier->awaitingVenue($tournament);
        }

        return $tournament;
    }

    /** Venue menyetujui pemakaian lapangan untuk turnamen EO dan memasang harga sewanya. */
    public function venueApprove(User $staff, Tournament $tournament, int $rent, ?string $note = null): Tournament
    {
        $this->authorizeVenue($staff, $tournament);

        if ($tournament->status !== TournamentStatus::AwaitingVenue) {
            throw new TournamentException('Permintaan ini sudah ditanggapi.');
        }

        if ($rent < 0) {
            throw new TournamentException('Harga sewa tidak boleh minus.');
        }

        $this->validateSchedule($tournament);

        DB::transaction(function () use ($staff, $tournament, $rent, $note): void {
            $this->blockCourts($staff, $tournament);
            $tournament->update([
                'status' => TournamentStatus::AwaitingApproval,
                'venue_rent' => $rent,
                'venue_note' => $note,
                'venue_responded_at' => now(),
                'venue_responded_by' => $staff->id,
            ]);
        });

        $this->notifier->venueApproved($tournament);
        $this->notifier->awaitingAdmin($tournament);

        return $tournament;
    }

    public function venueReject(User $staff, Tournament $tournament, string $reason): Tournament
    {
        $this->authorizeVenue($staff, $tournament);

        if ($tournament->status !== TournamentStatus::AwaitingVenue) {
            throw new TournamentException('Permintaan ini sudah ditanggapi.');
        }

        $tournament->update([
            'status' => TournamentStatus::Rejected,
            'rejection_note' => 'Ditolak venue: '.$reason,
            'venue_responded_at' => now(),
            'venue_responded_by' => $staff->id,
        ]);

        $this->notifier->rejected($tournament);

        return $tournament;
    }

    /** Admin menayangkan turnamen: pemain bisa melihat dan mendaftar. */
    public function approve(User $admin, Tournament $tournament): Tournament
    {
        $this->authorizeAdmin($admin);

        if ($tournament->status !== TournamentStatus::AwaitingApproval) {
            throw new TournamentException('Turnamen ini tidak sedang menunggu persetujuan admin.');
        }

        $tournament->update([
            'status' => TournamentStatus::Open,
            'approved_at' => now(),
            'approved_by' => $admin->id,
            'rejection_note' => null,
        ]);

        $this->notifier->published($tournament);

        return $tournament;
    }

    public function reject(User $admin, Tournament $tournament, string $reason): Tournament
    {
        $this->authorizeAdmin($admin);

        if (! in_array($tournament->status, [TournamentStatus::AwaitingVenue, TournamentStatus::AwaitingApproval], true)) {
            throw new TournamentException('Turnamen ini tidak sedang menunggu persetujuan.');
        }

        DB::transaction(function () use ($tournament, $reason): void {
            $this->releaseCourts($tournament);
            $tournament->update([
                'status' => TournamentStatus::Rejected,
                'rejection_note' => 'Ditolak admin: '.$reason,
            ]);
        });

        $this->notifier->rejected($tournament);

        return $tournament;
    }

    /**
     * Batalkan turnamen: penyelenggara (sebelum tayang) atau admin (kapan saja sebelum selesai).
     * Pengembalian uang pendaftaran ditangani di tahap pendaftaran.
     */
    public function cancel(User $actor, Tournament $tournament, string $reason): Tournament
    {
        if (in_array($tournament->status, [TournamentStatus::Finished, TournamentStatus::Cancelled], true)) {
            throw new TournamentException('Turnamen ini sudah selesai atau dibatalkan.');
        }

        if (! $actor->isAdmin()) {
            $this->authorizeOwner($actor, $tournament);

            if (! in_array($tournament->status, [TournamentStatus::Draft, TournamentStatus::AwaitingVenue, TournamentStatus::AwaitingApproval, TournamentStatus::Rejected], true)) {
                throw new TournamentException('Turnamen yang sudah tayang hanya bisa dibatalkan admin.');
            }
        }

        $wasPublic = $tournament->isPublic();

        DB::transaction(function () use ($tournament, $reason): void {
            $this->releaseCourts($tournament);
            $tournament->update([
                'status' => TournamentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'is_featured' => false,
            ]);
        });

        if ($wasPublic) {
            app(TournamentPayoutService::class)->handleCancellation($tournament);
        }

        return $tournament;
    }

    public function verifyOrganizer(User $admin, Organizer $organizer): Organizer
    {
        $this->authorizeAdmin($admin);

        $organizer->update([
            'status' => OrganizerStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $admin->id,
            'rejection_note' => null,
        ]);

        $this->notifier->organizerVerified($organizer);

        return $organizer;
    }

    public function rejectOrganizer(User $admin, Organizer $organizer, string $reason): Organizer
    {
        $this->authorizeAdmin($admin);

        $organizer->update([
            'status' => OrganizerStatus::Rejected,
            'verified_at' => null,
            'rejection_note' => $reason,
        ]);

        $this->notifier->organizerRejected($organizer);

        return $organizer;
    }

    /**
     * Cek jadwal sebelum diajukan / disetujui: lapangan milik venue & cabang yang sama,
     * jam di dalam jam buka, tanggal masuk jangkauan, dan pendaftaran tutup sebelum main.
     */
    public function validateSchedule(Tournament $tournament): void
    {
        $rows = $tournament->scheduleRows();
        if ($rows === []) {
            throw new TournamentException('Isi minimal satu hari pemakaian lapangan.');
        }

        $courts = Court::whereIn('id', $tournament->court_ids ?? [])->get();
        if ($courts->isEmpty()) {
            throw new TournamentException('Pilih minimal satu lapangan.');
        }

        foreach ($courts as $court) {
            if ($court->venue_id !== $tournament->venue_id || ! $court->is_active) {
                throw new TournamentException("{$court->name} tidak tersedia di venue ini.");
            }
            if ($court->sport !== $tournament->sport) {
                throw new TournamentException("{$court->name} bukan lapangan {$tournament->sport->label()}.");
            }
        }

        $earliest = today()->addDays((int) config('tournament.min_days_ahead'));
        $latest = today()->addDays((int) config('tournament.max_days_ahead'));
        $seen = [];

        foreach ($rows as $row) {
            $date = CarbonImmutable::parse($row['date']);
            $label = IndoDate::short($date);

            if ($date->lt($earliest)) {
                throw new TournamentException("Tanggal {$label} terlalu dekat. Turnamen paling cepat ".config('tournament.min_days_ahead').' hari dari sekarang.');
            }
            if ($date->gt($latest)) {
                throw new TournamentException("Tanggal {$label} terlalu jauh. Paling lambat ".config('tournament.max_days_ahead').' hari dari sekarang.');
            }
            if ($row['end_hour'] <= $row['start_hour']) {
                throw new TournamentException("Jam selesai di {$label} harus setelah jam mulai.");
            }

            foreach (range($row['start_hour'], $row['end_hour'] - 1) as $hour) {
                if (isset($seen[$row['date']][$hour])) {
                    throw new TournamentException("Jadwal {$label} bertumpuk. Gabungkan jamnya dalam satu baris.");
                }
                $seen[$row['date']][$hour] = true;
            }

            foreach ($courts as $court) {
                $open = $court->slotHoursOn($date);
                foreach (range($row['start_hour'], $row['end_hour'] - 1) as $hour) {
                    if (! in_array($hour, $open, true)) {
                        throw new TournamentException(sprintf('%s tutup di %s jam %02d:00.', $court->name, $label, $hour));
                    }
                }
            }
        }

        $firstDay = CarbonImmutable::parse($rows[0]['date']);
        $closes = $tournament->registration_closes_on;
        if (! $closes || $closes->gte($firstDay)) {
            throw new TournamentException('Pendaftaran harus tutup sebelum hari pertama turnamen.');
        }
        if ($closes->lt(today())) {
            throw new TournamentException('Tanggal tutup pendaftaran sudah lewat.');
        }
    }

    /** Tutup lapangan untuk semua baris jadwal dengan booking "blocked". */
    private function blockCourts(User $actor, Tournament $tournament): void
    {
        $this->bookings->releaseExpiredHolds();
        $this->releaseCourts($tournament);

        $courts = $tournament->courts();
        $rows = $tournament->scheduleRows();

        foreach ($rows as $row) {
            $hours = range($row['start_hour'], $row['end_hour'] - 1);
            $taken = BookingSlot::with('court')
                ->whereIn('court_id', $courts->pluck('id'))
                ->where('date', $row['date'])
                ->whereIn('start_hour', $hours)
                ->orderBy('start_hour')
                ->first();

            if ($taken) {
                throw new TournamentException(sprintf(
                    '%s di %s jam %02d:00 sudah terisi booking. Kosongkan dulu atau ubah jadwal turnamen.',
                    $taken->court->name,
                    IndoDate::short(CarbonImmutable::parse($row['date'])),
                    $taken->start_hour,
                ));
            }
        }

        try {
            foreach ($rows as $row) {
                foreach ($courts as $court) {
                    $booking = Booking::create([
                        'code' => Booking::newCode(),
                        'venue_id' => $tournament->venue_id,
                        'court_id' => $court->id,
                        'tournament_id' => $tournament->id,
                        'date' => $row['date'],
                        'start_hour' => $row['start_hour'],
                        'end_hour' => $row['end_hour'],
                        'customer_name' => 'Turnamen: '.mb_strimwidth($tournament->title, 0, 200, '…'),
                        'customer_phone' => '',
                        'note' => 'Dipakai turnamen '.$tournament->title,
                        'source' => BookingSource::Offline,
                        'status' => BookingStatus::Blocked,
                        'court_price' => 0,
                        'discount' => 0,
                        'service_fee' => 0,
                        'total' => 0,
                        'commission' => 0,
                        'created_by' => $actor->id,
                    ]);

                    foreach (range($row['start_hour'], $row['end_hour'] - 1) as $hour) {
                        BookingSlot::create([
                            'booking_id' => $booking->id,
                            'court_id' => $court->id,
                            'date' => $row['date'],
                            'start_hour' => $hour,
                            'price' => 0,
                        ]);
                    }
                }
            }
        } catch (UniqueConstraintViolationException) {
            throw new TournamentException('Sebagian jam baru saja dibooking orang lain. Muat ulang lalu cek jadwal lagi.');
        }
    }

    private function releaseCourts(Tournament $tournament): void
    {
        $ids = $tournament->courtBlocks()->where('status', BookingStatus::Blocked)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }

        BookingSlot::whereIn('booking_id', $ids)->delete();
        Booking::whereIn('id', $ids)->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now(), 'updated_at' => now()]);
    }

    /** Pemilik turnamen: akun EO-nya, atau staf venue untuk turnamen venue. Admin selalu boleh. */
    private function authorizeOwner(User $actor, Tournament $tournament): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        $allowed = $tournament->isVenueRun()
            ? $actor->isPartner() && $actor->venue_id === $tournament->venue_id
            : $tournament->organizer?->user_id === $actor->id;

        if (! $allowed) {
            throw new TournamentException('Kamu tidak punya akses ke turnamen ini.');
        }
    }

    private function authorizeVenue(User $staff, Tournament $tournament): void
    {
        if (! $staff->isAdmin() && $staff->venue_id !== $tournament->venue_id) {
            throw new TournamentException('Kamu tidak punya akses ke venue ini.');
        }
    }

    private function authorizeAdmin(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new TournamentException('Hanya admin yang bisa melakukan ini.');
        }
    }
}
