<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Pembayaran manual: pemain unggah bukti, admin menyetujui atau menolak. */
class PaymentService
{
    public function __construct(private BookingNotifier $notifier) {}

    public function submitProof(Booking $booking, UploadedFile $file): Payment
    {
        $booking->refresh();

        if (! $booking->isHoldActive()) {
            throw new InvalidArgumentException('Waktu pembayaran booking ini sudah habis.');
        }

        $payment = $booking->payment;
        $path = $file->store('payment-proofs/'.$booking->date, Payment::PROOF_DISK);

        DB::transaction(function () use ($booking, $payment, $path): void {
            $payment->update([
                'status' => PaymentStatus::Submitted,
                'proof_path' => $path,
                'submitted_at' => now(),
            ]);

            // Slot tetap dipegang selama menunggu verifikasi; batas ini jadi target waktu admin.
            $booking->update([
                'status' => BookingStatus::AwaitingVerification,
                'expires_at' => now()->addMinutes((int) config('booking.verification_minutes')),
            ]);
        });

        $this->notifyAdmins($booking);
        $this->notifier->proofSubmitted($booking);

        return $payment;
    }

    public function approve(Booking $booking, User $admin): void
    {
        $this->assertAwaitingVerification($booking);

        DB::transaction(function () use ($booking, $admin): void {
            $booking->payment->update([
                'status' => PaymentStatus::Approved,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);
            $booking->update(['status' => BookingStatus::Paid, 'paid_at' => now(), 'expires_at' => null]);
            $this->notifier->bookingPaid($booking);
        });
    }

    public function reject(Booking $booking, User $admin, string $reason): void
    {
        $this->assertAwaitingVerification($booking);

        DB::transaction(function () use ($booking, $admin, $reason): void {
            $booking->payment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'reject_reason' => $reason,
            ]);
            $booking->slots()->delete();
            $booking->update(['status' => BookingStatus::Rejected, 'expires_at' => null]);
            $booking->unsetRelation('payment');
            $this->notifier->paymentRejected($booking);
        });
    }

    /**
     * Tandai booking lunas sebagai refund (uang dikembalikan manual oleh admin). Slot dilepas
     * dan booking dikeluarkan dari settlement yang belum ditransfer.
     */
    public function refund(Booking $booking, User $admin, int $amount, string $note): void
    {
        $booking->refresh();

        $needsRefund = $booking->status === BookingStatus::NeedsRefund;

        if (! $needsRefund && ($booking->status !== BookingStatus::Paid || ! $booking->source->isOnline())) {
            throw new InvalidArgumentException('Hanya booking online yang sudah lunas yang bisa ditandai refund.');
        }

        if ($booking->settlement?->isTransferred()) {
            throw new InvalidArgumentException('Booking ini sudah masuk settlement yang ditransfer ke venue. Selesaikan selisihnya dengan venue secara manual.');
        }

        $paid = (int) ($booking->payments()->whereIn('status', [PaymentStatus::Approved, PaymentStatus::RefundDue])->latest('id')->value('amount')
            ?? $booking->payment?->amount ?? $booking->total);
        if ($amount < 1 || $amount > $paid) {
            throw new InvalidArgumentException('Nominal refund harus antara Rp1 dan '.Money::rupiah($paid).'.');
        }

        $settlement = $booking->settlement;

        DB::transaction(function () use ($booking, $admin, $amount, $note, $settlement): void {
            $booking->slots()->delete();
            $booking->update([
                'status' => BookingStatus::Refunded,
                'refunded_at' => now(),
                'refund_amount' => $amount,
                'refund_note' => $note,
                'refunded_by' => $admin->id,
                'settlement_id' => null,
            ]);
            $this->closeRefundDue($booking, $admin, $note);

            if ($settlement) {
                app(SettlementService::class)->recalculate($settlement);
            }
        });
    }

    /**
     * Pembayaran QRIS ganda (booking sudah lunas lewat pembayaran lain) sudah dikembalikan
     * ke pemain. Booking-nya sendiri tetap lunas.
     */
    public function resolveDuplicate(Booking $booking, User $admin, string $note): void
    {
        if (! $booking->hasRefundDue()) {
            throw new InvalidArgumentException('Tidak ada pembayaran yang perlu dikembalikan di booking ini.');
        }

        $this->closeRefundDue($booking, $admin, $note);
    }

    private function closeRefundDue(Booking $booking, User $admin, string $note): void
    {
        $booking->payments()->where('status', PaymentStatus::RefundDue)->update([
            'status' => PaymentStatus::Void,
            'reject_reason' => str('Dikembalikan: '.$note)->limit(250)->toString(),
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
    }

    private function assertAwaitingVerification(Booking $booking): void
    {
        $booking->refresh();

        if ($booking->status !== BookingStatus::AwaitingVerification) {
            throw new InvalidArgumentException('Booking ini tidak sedang menunggu verifikasi.');
        }
    }

    /** Lonceng notifikasi di panel admin. WA ke admin dikirim lewat BookingNotifier. */
    private function notifyAdmins(Booking $booking): void
    {
        $booking->loadMissing(['venue', 'payment']);
        $admins = User::where('role', UserRole::Admin)->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::make()
            ->title("Bukti transfer baru: {$booking->code}")
            ->body("{$booking->venue->name} · ".Money::rupiah($booking->payment->amount))
            ->icon('heroicon-o-banknotes')
            ->warning()
            ->actions([
                Action::make('cek')->label('Cek sekarang')->button()
                    ->url(route('filament.admin.resources.bookings.view', $booking)),
            ])
            ->sendToDatabase($admins);
    }
}
