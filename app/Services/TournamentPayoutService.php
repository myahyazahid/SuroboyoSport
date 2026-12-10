<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Enums\WaMessageType;
use App\Exceptions\TournamentException;
use App\Models\Payment;
use App\Models\Tournament;
use App\Models\TournamentPayout;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Support\Money;
use App\Support\Phone;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Uang turnamen: biaya daftar ditahan platform sampai turnamen selesai, lalu dicairkan.
 * Komisi platform dipotong dulu, sewa lapangan ke venue, sisanya ke penyelenggara.
 * Fee layanan pemain sepenuhnya milik platform.
 */
class TournamentPayoutService
{
    public function __construct(
        private BookingNotifier $wa,
        private RegistrationNotifier $notifier,
    ) {}

    /**
     * @return array{participants: int, gross: int, service_fees: int, commission: int, net: int, venue_rent: int, venue_amount: int, organizer_amount: int, shortfall: int}
     */
    public function summary(Tournament $t): array
    {
        $paid = $t->registrations()->where('status', RegistrationStatus::Confirmed)->where('total', '>', 0);
        $gross = (int) (clone $paid)->sum('entry_fee');
        $commission = (int) (clone $paid)->sum('commission');
        $net = max(0, $gross - $commission);

        if ($t->isVenueRun()) {
            $venue = $net;
            $organizer = 0;
            $rent = 0;
            $shortfall = 0;
        } else {
            $rent = (int) $t->venue_rent;
            $venue = min($rent, $net);
            $organizer = $net - $venue;
            $shortfall = $rent - $venue;
        }

        return [
            'participants' => (clone $paid)->count(),
            'gross' => $gross,
            'service_fees' => (int) (clone $paid)->sum('service_fee'),
            'commission' => $commission,
            'net' => $net,
            'venue_rent' => $rent,
            'venue_amount' => $venue,
            'organizer_amount' => $organizer,
            'shortfall' => $shortfall,
        ];
    }

    /** Dipanggil saat turnamen selesai. Aman dipanggil ulang. */
    public function createPayouts(Tournament $t): void
    {
        if ($t->status !== TournamentStatus::Finished) {
            throw new TournamentException('Pencairan dibuat setelah turnamen selesai.');
        }

        $s = $this->summary($t);
        $t->loadMissing(['venue', 'organizer']);

        DB::transaction(function () use ($t, $s): void {
            if ($s['venue_amount'] > 0) {
                TournamentPayout::firstOrCreate(['tournament_id' => $t->id, 'recipient' => TournamentPayout::TO_VENUE], [
                    'venue_id' => $t->venue_id,
                    'amount' => $s['venue_amount'],
                    'bank_name' => $t->venue->bank_name,
                    'bank_account_number' => $t->venue->bank_account_number,
                    'bank_account_name' => $t->venue->bank_account_name,
                    'status' => TournamentPayout::PENDING,
                ]);
            }
            if ($s['organizer_amount'] > 0 && $t->organizer) {
                TournamentPayout::firstOrCreate(['tournament_id' => $t->id, 'recipient' => TournamentPayout::TO_ORGANIZER], [
                    'organizer_id' => $t->organizer_id,
                    'amount' => $s['organizer_amount'],
                    'bank_name' => $t->organizer->bank_name,
                    'bank_account_number' => $t->organizer->bank_account_number,
                    'bank_account_name' => $t->organizer->bank_account_name,
                    'status' => TournamentPayout::PENDING,
                ]);
            }
        });

        $this->bellAdmins('Pencairan turnamen siap', "{$t->title} selesai · ".Money::rupiah($s['net']).' siap dicairkan.');
    }

    public function markTransferred(TournamentPayout $payout, User $admin, string $proofPath, ?string $note = null): void
    {
        if (! $admin->isAdmin()) {
            throw new TournamentException('Hanya admin yang bisa menandai pencairan.');
        }
        if ($payout->isTransferred()) {
            throw new TournamentException('Pencairan ini sudah ditandai ditransfer.');
        }
        $pendingRefunds = TournamentRegistration::where('tournament_id', $payout->tournament_id)->awaitingRefund()->count();
        if ($payout->recipient === TournamentPayout::TO_ORGANIZER && $pendingRefunds > 0) {
            throw new TournamentException("Masih ada {$pendingRefunds} refund peserta turnamen ini yang belum diproses.");
        }

        $payout->update([
            'status' => TournamentPayout::TRANSFERRED,
            'transferred_at' => now(),
            'transferred_by' => $admin->id,
            'proof_path' => $proofPath,
            'note' => $note,
        ]);

        $this->notifyPayout($payout->fresh(['tournament', 'venue', 'organizer.user']));
    }

    /* ---------------- Refund ---------------- */

    /** Admin membatalkan turnamen yang sudah tayang: tagihan dibatalkan, yang sudah bayar masuk antrean refund. */
    public function handleCancellation(Tournament $t): int
    {
        $refunds = 0;
        $regs = $t->registrations()->whereIn('status', [
            RegistrationStatus::AwaitingPayment, RegistrationStatus::AwaitingVerification,
            RegistrationStatus::AwaitingApproval, RegistrationStatus::Confirmed,
        ])->get();

        foreach ($regs as $reg) {
            $paid = $reg->total > 0 && ($reg->paid_at !== null || $reg->status === RegistrationStatus::AwaitingVerification);
            DB::transaction(function () use ($reg, $paid): void {
                if ($paid) {
                    $reg->update(['status' => RegistrationStatus::NeedsRefund, 'expires_at' => null]);
                    $reg->payments()->whereIn('status', [PaymentStatus::Approved, PaymentStatus::Submitted])->update(['status' => PaymentStatus::RefundDue]);
                } else {
                    $reg->update(['status' => RegistrationStatus::Cancelled, 'cancelled_at' => now(), 'expires_at' => null]);
                    $reg->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);
                }
            });
            $this->notifier->tournamentCancelled($reg->fresh(), $paid);
            $refunds += $paid ? 1 : 0;
        }

        if ($refunds > 0) {
            $this->bellAdmins("Refund turnamen: {$t->title}", "{$refunds} peserta perlu dikembalikan uangnya.");
        }

        return $refunds;
    }

    public function markRefunded(TournamentRegistration $reg, User $admin, int $amount, ?string $note = null): void
    {
        if (! $admin->isAdmin()) {
            throw new TournamentException('Hanya admin yang bisa menandai refund.');
        }
        $reg->refresh();
        if (! $reg->isAwaitingRefund()) {
            throw new TournamentException('Pendaftaran ini tidak sedang menunggu refund.');
        }
        if ($amount < 1 || $amount > $reg->refundableAmount()) {
            throw new TournamentException('Nominal refund 1 sampai '.Money::rupiah($reg->refundableAmount()).'.');
        }

        DB::transaction(function () use ($reg, $admin, $amount, $note): void {
            $reg->update([
                'status' => RegistrationStatus::Refunded,
                'refunded_at' => now(),
                'refund_amount' => $amount,
                'refund_note' => $note,
                'refunded_by' => $admin->id,
            ]);
            Payment::where('tournament_registration_id', $reg->id)->where('status', PaymentStatus::RefundDue)
                ->update(['status' => PaymentStatus::Void, 'updated_at' => now()]);
        });

        $this->notifier->refunded($reg->fresh());
    }

    /* ---------------- Notifikasi ---------------- */

    private function notifyPayout(TournamentPayout $payout): void
    {
        $t = $payout->tournament;
        $phone = $payout->recipient === TournamentPayout::TO_VENUE
            ? Phone::normalize($payout->venue?->whatsapp)
            : Phone::normalize($payout->organizer?->phone);

        if ($phone) {
            $this->wa->send(WaMessageType::TournamentPayout, $phone, implode("\n", array_filter([
                '*Pencairan turnamen sudah ditransfer* 💸',
                '',
                "Turnamen: {$t->title}",
                $payout->recipient === TournamentPayout::TO_VENUE ? 'Untuk: sewa lapangan / bagian venue' : 'Untuk: bagian penyelenggara',
                'Jumlah: *'.Money::rupiah($payout->amount).'*',
                $payout->bankLabel() ? 'Ke: '.$payout->bankLabel() : null,
                $payout->note ? "Catatan: {$payout->note}" : null,
                '',
                'Rincian & bukti transfer ada di halaman turnamen di dashboard.',
            ], fn ($l) => $l !== null)));
        }

        $users = $payout->recipient === TournamentPayout::TO_VENUE
            ? User::where('role', UserRole::Partner)->where('venue_id', $payout->venue_id)->get()
            : collect([$payout->organizer?->user])->filter();
        foreach ($users as $user) {
            $this->bell($user, 'Pencairan turnamen ditransfer', "{$t->title} · ".Money::rupiah($payout->amount));
        }
    }

    private function bellAdmins(string $title, string $body): void
    {
        foreach (User::where('role', UserRole::Admin)->get() as $admin) {
            $this->bell($admin, $title, $body);
        }
    }

    private function bell(User $user, string $title, string $body): void
    {
        try {
            $user->notifyNow(Notification::make()->title($title)->body($body)->info()->toDatabase());
        } catch (Throwable $e) {
            report($e);
        }
    }
}
