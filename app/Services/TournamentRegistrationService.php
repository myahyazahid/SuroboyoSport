<?php

namespace App\Services;

use App\Enums\ParticipantType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\TournamentException;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Services\Payments\GatewayNotification;
use App\Services\Payments\PaymentGatewayException;
use App\Support\Money;
use App\Support\PaymentMethods;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pendaftaran peserta turnamen: kunci kuota → bayar (QRIS otomatis / transfer manual) → terdaftar.
 * Alur pembayarannya sama dengan booking lapangan dan memakai tabel payments yang sama.
 */
class TournamentRegistrationService
{
    public function __construct(
        private BookingService $bookings,
        private RegistrationNotifier $notifier,
    ) {}

    public static function serviceFee(): int
    {
        return (int) Setting::get('tournament.service_fee', (string) config('tournament.service_fee'));
    }

    /**
     * @param  array{team_name?: string, members?: list<string>, note?: string|null}  $data
     */
    public function register(User $player, Tournament $tournament, array $data): TournamentRegistration
    {
        if (! $player->isPlayer() || ! $player->hasVerifiedPhone()) {
            throw new TournamentException('Masuk dan verifikasi nomor WhatsApp dulu sebelum mendaftar.');
        }

        $members = $this->validateMembers($tournament, $data['members'] ?? []);
        $teamName = trim((string) ($data['team_name'] ?? ''));
        if ($tournament->participant_type === ParticipantType::Single) {
            $teamName = $members[0];
        } elseif ($teamName === '') {
            throw new TournamentException($tournament->participant_type === ParticipantType::Team ? 'Isi nama tim.' : 'Isi nama pasangan.');
        }

        $this->releaseExpiredHolds();

        $fee = (int) $tournament->entry_fee;
        $serviceFee = $fee > 0 ? self::serviceFee() : 0;
        $total = $fee + $serviceFee;
        $uniqueCode = $total > 0 ? $this->bookings->pickUniqueCode($total) : 0;
        $code = TournamentRegistration::newCode();

        $registration = DB::transaction(function () use ($player, $tournament, $teamName, $members, $data, $fee, $serviceFee, $total, $uniqueCode, $code): TournamentRegistration {
            // Kunci baris turnamen supaya dua orang tidak merebut sisa kuota terakhir bersamaan.
            $t = Tournament::whereKey($tournament->id)->lockForUpdate()->first();

            if (! $t->acceptsRegistrations()) {
                throw new TournamentException('Pendaftaran turnamen ini sudah ditutup.');
            }
            if ($t->remainingSpots() < 1) {
                throw new TournamentException('Kuota peserta sudah penuh.');
            }
            if ($t->registrations()->where('user_id', $player->id)->whereIn('status', RegistrationStatus::holding())
                ->where(fn ($q) => $q->where('status', '!=', RegistrationStatus::AwaitingPayment)->orWhere('expires_at', '>', now()))->exists()) {
                throw new TournamentException('Kamu sudah mendaftar di turnamen ini. Cek di halaman Booking › Turnamen.');
            }
            if ($t->registrations()->whereIn('status', RegistrationStatus::holding())->whereRaw('lower(team_name) = ?', [mb_strtolower($teamName)])->exists()) {
                throw new TournamentException("Nama \"{$teamName}\" sudah dipakai peserta lain. Pakai nama lain ya.");
            }

            $free = $total === 0;
            $reg = TournamentRegistration::create([
                'code' => $code,
                'tournament_id' => $t->id,
                'user_id' => $player->id,
                'team_name' => mb_strimwidth($teamName, 0, 60),
                'captain_name' => $player->name,
                'captain_phone' => $player->phone,
                'members' => $members,
                'note' => filled($data['note'] ?? null) ? mb_strimwidth(trim($data['note']), 0, 250) : null,
                'status' => $free ? $this->statusAfterPayment($t) : RegistrationStatus::AwaitingPayment,
                'entry_fee' => $fee,
                'service_fee' => $serviceFee,
                'total' => $total,
                'commission' => (int) round($fee * $t->commission_percent / 100),
                'expires_at' => $free ? null : now()->addMinutes((int) config('tournament.hold_minutes')),
                'paid_at' => $free ? now() : null,
                'approved_at' => $free && ! $t->manual_approval ? now() : null,
            ]);

            if (! $free) {
                $reg->payments()->create([
                    'method' => PaymentMethod::Manual,
                    'status' => PaymentStatus::Pending,
                    'amount' => $total + $uniqueCode,
                    'unique_code' => $uniqueCode,
                ]);
            }

            return $reg;
        }, attempts: 3);

        if ($registration->paid_at) {
            $this->notifier->paid($registration);
        }

        return $registration;
    }

    public function cancel(TournamentRegistration $reg): void
    {
        $reg->refresh();
        if ($reg->status !== RegistrationStatus::AwaitingPayment) {
            throw new TournamentException('Pendaftaran ini tidak bisa dibatalkan.');
        }

        DB::transaction(function () use ($reg): void {
            $reg->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);
            $reg->update(['status' => RegistrationStatus::Cancelled, 'cancelled_at' => now(), 'expires_at' => null]);
        });
    }

    public function releaseExpiredHolds(): int
    {
        $ids = TournamentRegistration::where('status', RegistrationStatus::AwaitingPayment)->where('expires_at', '<=', now())->pluck('id');
        if ($ids->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($ids): void {
            TournamentRegistration::whereIn('id', $ids)->update(['status' => RegistrationStatus::Expired, 'updated_at' => now()]);
            Payment::whereIn('tournament_registration_id', $ids)->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Void, 'updated_at' => now()]);
        });

        return $ids->count();
    }

    /* ---------------- Pembayaran manual ---------------- */

    public function submitProof(TournamentRegistration $reg, UploadedFile $file): Payment
    {
        $reg->refresh();
        if (! $reg->isHoldActive()) {
            throw new TournamentException('Waktu pembayaran pendaftaran ini sudah habis.');
        }

        $payment = $reg->payment;
        if (! $payment || $payment->isGateway()) {
            $payment = $this->switchToManual($reg);
        }

        $path = $file->store('payment-proofs/turnamen', Payment::PROOF_DISK);

        DB::transaction(function () use ($reg, $payment, $path): void {
            $payment->update(['status' => PaymentStatus::Submitted, 'proof_path' => $path, 'submitted_at' => now()]);
            // Kuota tetap dipegang selama admin memverifikasi.
            $reg->update([
                'status' => RegistrationStatus::AwaitingVerification,
                'expires_at' => now()->addMinutes((int) config('booking.verification_minutes')),
            ]);
        });

        $this->notifier->proofSubmitted($reg);

        return $payment;
    }

    public function approvePayment(TournamentRegistration $reg, User $admin): void
    {
        $reg->refresh();
        if ($reg->status !== RegistrationStatus::AwaitingVerification) {
            throw new TournamentException('Pendaftaran ini tidak sedang menunggu verifikasi.');
        }

        DB::transaction(function () use ($reg, $admin): void {
            $reg->payment->update(['status' => PaymentStatus::Approved, 'verified_by' => $admin->id, 'verified_at' => now()]);
            $this->markPaid($reg);
        });

        $this->notifier->paid($reg->fresh());
    }

    public function rejectPayment(TournamentRegistration $reg, User $admin, string $reason): void
    {
        $reg->refresh();
        if ($reg->status !== RegistrationStatus::AwaitingVerification) {
            throw new TournamentException('Pendaftaran ini tidak sedang menunggu verifikasi.');
        }

        DB::transaction(function () use ($reg, $admin, $reason): void {
            $reg->payment->update([
                'status' => PaymentStatus::Rejected, 'verified_by' => $admin->id, 'verified_at' => now(), 'reject_reason' => $reason,
            ]);
            $reg->update(['status' => RegistrationStatus::Rejected, 'expires_at' => null]);
        });

        $reg->unsetRelation('payment');
        $this->notifier->paymentRejected($reg);
    }

    /* ---------------- QRIS otomatis ---------------- */

    /** @throws PaymentGatewayException */
    public function startQris(TournamentRegistration $reg): Payment
    {
        $reg->refresh();
        if (! PaymentMethods::qrisEnabled()) {
            throw new TournamentException('QRIS otomatis sedang tidak tersedia. Pakai transfer manual ya.');
        }
        if (! $reg->isHoldActive()) {
            throw new TournamentException('Waktu pembayaran pendaftaran ini sudah habis.');
        }

        $current = $reg->payment;
        if ($current?->hasActiveQr()) {
            return $current;
        }
        if ($reg->expires_at->diffInSeconds(now(), true) < 60) {
            throw new TournamentException('Sisa waktu terlalu singkat untuk membuat QRIS baru.');
        }

        $gateway = PaymentMethods::gateway();
        $payment = $reg->payments()->create([
            'method' => PaymentMethod::Gateway,
            'gateway' => $gateway->name(),
            'status' => PaymentStatus::Pending,
            'amount' => $reg->total,
            'unique_code' => 0,
        ]);

        try {
            $charge = $gateway->createCharge($reg->code.'-'.$payment->id, $reg->total, $reg->expires_at);
        } catch (PaymentGatewayException $e) {
            $payment->delete();
            Log::warning('QRIS turnamen gagal dibuat', ['registration' => $reg->code, 'error' => $e->getMessage()]);

            throw $e;
        }

        DB::transaction(function () use ($reg, $payment, $charge): void {
            $payment->update([
                'gateway_reference' => $charge->reference,
                'qr_string' => $charge->qrString,
                'qr_url' => $charge->qrUrl,
                'gateway_expires_at' => $charge->expiresAt,
            ]);
            $reg->payments()->whereKeyNot($payment->id)->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);
        });

        $reg->unsetRelation('payment');

        return $payment->refresh();
    }

    public function switchToManual(TournamentRegistration $reg): Payment
    {
        $reg->refresh();
        if (! $reg->isHoldActive()) {
            throw new TournamentException('Waktu pembayaran pendaftaran ini sudah habis.');
        }

        $current = $reg->payment;
        if ($current && ! $current->isGateway() && $current->status === PaymentStatus::Pending) {
            return $current;
        }

        $uniqueCode = $this->bookings->pickUniqueCode($reg->total);
        $payment = DB::transaction(function () use ($reg, $uniqueCode): Payment {
            $reg->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);

            return $reg->payments()->create([
                'method' => PaymentMethod::Manual,
                'status' => PaymentStatus::Pending,
                'amount' => $reg->total + $uniqueCode,
                'unique_code' => $uniqueCode,
            ]);
        });

        $reg->unsetRelation('payment');

        return $payment;
    }

    /** Dipanggil QrisPaymentService::handle untuk pembayaran milik pendaftaran turnamen. */
    public function handleGatewayPaid(Payment $payment, GatewayNotification $n): string
    {
        if ($n->amount < $payment->amount) {
            Log::error('Nominal QRIS turnamen lebih kecil dari tagihan', ['payment' => $payment->id, 'paid' => $n->amount]);

            return 'amount_mismatch';
        }

        $result = DB::transaction(function () use ($payment): string {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if (in_array($payment->status, [PaymentStatus::Approved, PaymentStatus::RefundDue], true)) {
                return 'duplicate';
            }

            $reg = TournamentRegistration::whereKey($payment->tournament_registration_id)->lockForUpdate()->first();
            $t = Tournament::whereKey($reg->tournament_id)->lockForUpdate()->first();
            $paidFields = ['paid_at' => now(), 'verified_at' => now()];

            $stillValid = in_array($reg->status, [RegistrationStatus::AwaitingPayment, RegistrationStatus::AwaitingVerification], true);
            // Bayar telat: boleh diterima kalau pendaftaran masih buka dan kuota masih ada.
            $reclaimable = in_array($reg->status, [RegistrationStatus::Expired, RegistrationStatus::Cancelled, RegistrationStatus::Rejected], true)
                && $t->acceptsRegistrations() && $t->remainingSpots() > 0;

            if ($stillValid || $reclaimable) {
                $payment->update(['status' => PaymentStatus::Approved] + $paidFields);
                $reg->payments()->whereKeyNot($payment->id)->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Submitted])
                    ->update(['status' => PaymentStatus::Void]);
                $this->markPaid($reg);

                return 'paid';
            }

            $payment->update(['status' => PaymentStatus::RefundDue] + $paidFields);
            if ($reg->status !== RegistrationStatus::Confirmed && $reg->status !== RegistrationStatus::AwaitingApproval) {
                $reg->update(['status' => RegistrationStatus::NeedsRefund, 'expires_at' => null]);

                return 'late';
            }

            return 'refund_due';
        });

        $reg = TournamentRegistration::find($payment->tournament_registration_id);
        match ($result) {
            'paid' => $this->notifier->paid($reg),
            'late' => $this->notifier->latePayment($reg),
            default => null,
        };

        return $result === 'late' ? 'refund_due' : $result;
    }

    /** Lokal saja: anggap QR sudah dibayar (gateway simulasi). */
    public function simulatePaid(Payment $payment): string
    {
        return app(QrisPaymentService::class)->simulatePaid($payment);
    }

    public function syncQris(Payment $payment): void
    {
        app(QrisPaymentService::class)->sync($payment);
    }

    /* ---------------- Persetujuan panitia ---------------- */

    public function approve(User $actor, TournamentRegistration $reg): void
    {
        $this->authorizeOrganizer($actor, $reg);
        $reg->refresh();
        if ($reg->status !== RegistrationStatus::AwaitingApproval) {
            throw new TournamentException('Pendaftar ini tidak sedang menunggu persetujuan.');
        }

        $reg->update(['status' => RegistrationStatus::Confirmed, 'approved_at' => now()]);
        $this->notifier->approved($reg);
    }

    public function decline(User $actor, TournamentRegistration $reg, string $reason): void
    {
        $this->authorizeOrganizer($actor, $reg);
        $reg->refresh();
        if (! in_array($reg->status, [RegistrationStatus::AwaitingApproval, RegistrationStatus::Confirmed], true)) {
            throw new TournamentException('Pendaftar ini tidak bisa ditolak.');
        }
        if (! in_array($reg->tournament->status, [TournamentStatus::Open, TournamentStatus::RegistrationClosed], true)) {
            throw new TournamentException('Peserta tidak bisa ditolak setelah turnamen dimulai.');
        }
        if ($reg->tournament->hasBracket() && $reg->status === RegistrationStatus::Confirmed) {
            throw new TournamentException('Bagan sudah dibuat. Hapus bagan dulu sebelum menolak peserta.');
        }

        $reg->update(['status' => RegistrationStatus::Declined, 'declined_at' => now(), 'decline_reason' => $reason]);
        $this->notifier->declined($reg);
    }

    private function markPaid(TournamentRegistration $reg): void
    {
        $t = $reg->tournament()->first();
        $status = $this->statusAfterPayment($t);
        $reg->update([
            'status' => $status,
            'paid_at' => now(),
            'expires_at' => null,
            'cancelled_at' => null,
            'approved_at' => $status === RegistrationStatus::Confirmed ? now() : null,
        ]);
    }

    private function statusAfterPayment(Tournament $t): RegistrationStatus
    {
        return $t->manual_approval ? RegistrationStatus::AwaitingApproval : RegistrationStatus::Confirmed;
    }

    /**
     * @param  list<mixed>  $members
     * @return list<string>
     */
    private function validateMembers(Tournament $t, array $members): array
    {
        $names = array_values(array_filter(array_map(fn ($m) => mb_strimwidth(trim((string) $m), 0, 60), $members), fn ($m) => $m !== ''));
        $min = $t->participant_type === ParticipantType::Team ? $t->min_members : ($t->participant_type === ParticipantType::Pair ? 2 : 1);
        $max = $t->participant_type === ParticipantType::Team ? $t->max_members : $min;

        if (count($names) < $min) {
            throw new TournamentException($min === 1 ? 'Isi nama peserta.' : "Isi minimal {$min} nama pemain.");
        }
        if (count($names) > $max) {
            throw new TournamentException("Maksimal {$max} pemain.");
        }

        return $names;
    }

    private function authorizeOrganizer(User $actor, TournamentRegistration $reg): void
    {
        if (! $reg->tournament->isManagedBy($actor)) {
            throw new TournamentException('Kamu tidak punya akses ke turnamen ini.');
        }
    }

    public static function totalLabel(TournamentRegistration $reg): string
    {
        return Money::rupiah($reg->payment?->amount ?? $reg->total);
    }
}
