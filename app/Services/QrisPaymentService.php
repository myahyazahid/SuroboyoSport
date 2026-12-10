<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Payment;
use App\Services\Payments\FakeGateway;
use App\Services\Payments\GatewayNotification;
use App\Services\Payments\PaymentGatewayException;
use App\Services\Payments\QrisGateway;
use App\Support\PaymentMethods;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * QRIS otomatis lewat payment gateway (opsi ke-2 di samping transfer manual).
 * Booking lunas otomatis dari webhook gateway; tanpa campur tangan admin.
 */
class QrisPaymentService
{
    public function __construct(private BookingNotifier $notifier, private BookingService $bookings) {}

    /**
     * Buat (atau pakai ulang) tagihan QRIS untuk booking yang masih menunggu pembayaran.
     *
     * @throws PaymentGatewayException
     * @throws InvalidArgumentException
     */
    public function start(Booking $booking): Payment
    {
        $booking->refresh();
        $gateway = $this->gateway();

        if (! $booking->isHoldActive()) {
            throw new InvalidArgumentException('Waktu pembayaran booking ini sudah habis.');
        }

        $current = $booking->payment;
        if ($current?->hasActiveQr()) {
            return $current;
        }

        if ($booking->expires_at->diffInSeconds(now(), true) < 60) {
            throw new InvalidArgumentException('Sisa waktu terlalu singkat untuk membuat QRIS baru.');
        }

        $payment = $booking->payments()->create([
            'method' => PaymentMethod::Gateway,
            'gateway' => $gateway->name(),
            'status' => PaymentStatus::Pending,
            'amount' => $booking->total,
            'unique_code' => 0,
        ]);

        try {
            // Panggilan HTTP sengaja di luar transaksi database.
            $charge = $gateway->createCharge($this->orderId($booking, $payment), $booking->total, $booking->expires_at);
        } catch (PaymentGatewayException $e) {
            $payment->delete();
            Log::warning('QRIS gagal dibuat', ['booking' => $booking->code, 'error' => $e->getMessage()]);

            throw $e;
        }

        DB::transaction(function () use ($booking, $payment, $charge): void {
            $payment->update([
                'gateway_reference' => $charge->reference,
                'qr_string' => $charge->qrString,
                'qr_url' => $charge->qrUrl,
                'gateway_expires_at' => $charge->expiresAt,
            ]);

            // Tagihan lama yang belum dibayar tidak dipakai lagi. Kalau ternyata tetap dibayar,
            // webhook-nya masih dikenali lewat gateway_reference.
            $booking->payments()->whereKeyNot($payment->id)->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Void]);
        });

        $booking->unsetRelation('payment');

        return $payment->refresh();
    }

    /** Pemain pindah ke transfer manual: buat tagihan baru dengan kode unik. */
    public function switchToManual(Booking $booking): Payment
    {
        $booking->refresh();

        if (! $booking->isHoldActive()) {
            throw new InvalidArgumentException('Waktu pembayaran booking ini sudah habis.');
        }

        $current = $booking->payment;
        if ($current && ! $current->isGateway() && $current->status === PaymentStatus::Pending) {
            return $current;
        }

        $uniqueCode = $this->bookings->pickUniqueCode($booking->total);

        $payment = DB::transaction(function () use ($booking, $uniqueCode): Payment {
            $booking->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);

            return $booking->payments()->create([
                'method' => PaymentMethod::Manual,
                'status' => PaymentStatus::Pending,
                'amount' => $booking->total + $uniqueCode,
                'unique_code' => $uniqueCode,
            ]);
        });

        $booking->unsetRelation('payment');

        return $payment;
    }

    /**
     * Proses kabar dari gateway (webhook atau cek status). Aman dipanggil berkali-kali
     * untuk transaksi yang sama: pembayaran yang sudah diproses tidak diproses ulang.
     *
     * @return string hasil singkat untuk log/respons webhook
     */
    public function handle(GatewayNotification $n): string
    {
        $payment = Payment::where('method', PaymentMethod::Gateway)->where('gateway_reference', $n->orderId)->first();

        if (! $payment) {
            Log::warning('Notifikasi gateway untuk order tak dikenal', ['order_id' => $n->orderId]);

            return 'unknown_order';
        }

        if ($n->isPaid()) {
            return $payment->isForRegistration()
                ? app(TournamentRegistrationService::class)->handleGatewayPaid($payment, $n)
                : $this->markPaid($payment, $n);
        }

        if (in_array($n->status, [GatewayNotification::EXPIRED, GatewayNotification::FAILED], true)) {
            Payment::whereKey($payment->id)->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Void]);

            return 'voided';
        }

        return 'pending';
    }

    /**
     * Cek status langsung ke gateway, dipanggil dari halaman booking yang terbuka.
     * Dibatasi supaya tidak membanjiri API gateway.
     */
    public function sync(Payment $payment): void
    {
        $gateway = PaymentMethods::gateway();

        if (! $gateway || ! $payment->isGateway() || $payment->status !== PaymentStatus::Pending || ! $payment->gateway_reference) {
            return;
        }

        if (! Cache::add("qris-sync:{$payment->id}", true, (int) config('payment.sync_every'))) {
            return;
        }

        try {
            $this->handle($gateway->status($payment->gateway_reference));
        } catch (PaymentGatewayException $e) {
            Log::info('Cek status QRIS gagal', ['payment' => $payment->id, 'error' => $e->getMessage()]);
        }
    }

    /** Lokal saja: anggap QR sudah dibayar (gateway simulasi). */
    public function simulatePaid(Payment $payment): string
    {
        $gateway = PaymentMethods::gateway();

        if (! PaymentMethods::canSimulate() || ! $gateway instanceof FakeGateway) {
            throw new InvalidArgumentException('Simulasi pembayaran hanya untuk mode lokal.');
        }

        return $this->handle($gateway->markPaid($payment->gateway_reference, $payment->amount));
    }

    private function markPaid(Payment $payment, GatewayNotification $n): string
    {
        if ($n->amount < $payment->amount) {
            Log::error('Nominal QRIS lebih kecil dari tagihan', ['payment' => $payment->id, 'paid' => $n->amount, 'expected' => $payment->amount]);
            Cache::add("qris-mismatch:{$payment->id}", true, now()->addDay()) && $this->notifier->adminRefundDue($payment->booking, 'Nominal QRIS yang masuk ('.$n->amount.') lebih kecil dari tagihan. Cek di dashboard gateway.');

            return 'amount_mismatch';
        }

        return DB::transaction(function () use ($payment): string {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if (in_array($payment->status, [PaymentStatus::Approved, PaymentStatus::RefundDue], true)) {
                return 'duplicate';
            }

            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->first();
            $paidFields = ['paid_at' => now(), 'verified_at' => now()];

            if (in_array($booking->status, [BookingStatus::AwaitingPayment, BookingStatus::AwaitingVerification], true)
                || (in_array($booking->status, [BookingStatus::Expired, BookingStatus::Cancelled, BookingStatus::Rejected], true) && $this->reclaimSlots($booking))) {
                $payment->update(['status' => PaymentStatus::Approved] + $paidFields);
                $booking->payments()->whereKeyNot($payment->id)
                    ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Submitted])
                    ->update(['status' => PaymentStatus::Void]);
                $booking->update(['status' => BookingStatus::Paid, 'paid_at' => now(), 'expires_at' => null, 'cancelled_at' => null]);
                $this->notifier->bookingPaid($booking);

                return 'paid';
            }

            // Uang masuk tapi booking tidak bisa dipakai: slot sudah diambil orang / jamnya lewat,
            // atau booking ini sudah lunas lewat pembayaran lain (bayar dobel).
            $payment->update(['status' => PaymentStatus::RefundDue] + $paidFields);

            if ($booking->status !== BookingStatus::Paid) {
                $booking->update(['status' => BookingStatus::NeedsRefund, 'expires_at' => null]);
                $this->notifier->latePayment($booking);
                $this->notifier->adminRefundDue($booking, 'QRIS dibayar setelah slot dilepas dan slotnya sudah tidak tersedia.');
            } else {
                $this->notifier->adminRefundDue($booking, 'Booking ini sudah lunas, tapi ada pembayaran QRIS kedua.');
            }

            return 'refund_due';
        });
    }

    /**
     * Pasang lagi slot booking yang sudah dilepas (bayar telat). Gagal kalau ada jam yang
     * sudah diambil orang lain atau jamnya sudah lewat.
     */
    private function reclaimSlots(Booking $booking): bool
    {
        $day = $booking->day();
        $lastHour = $booking->end_hour - 1;

        if ($day->setTime($lastHour, 0)->isPast()) {
            return false;
        }

        $hours = range($booking->start_hour, $lastHour);
        $count = count($hours);

        try {
            DB::transaction(function () use ($booking, $hours, $count): void {
                foreach ($hours as $i => $hour) {
                    // Harga per jam asli tidak disimpan setelah slot dilepas: dibagi rata (total booking tetap).
                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'court_id' => $booking->court_id,
                        'date' => $booking->date,
                        'start_hour' => $hour,
                        'price' => intdiv($booking->court_price, $count) + ($i === 0 ? $booking->court_price % $count : 0),
                        'discount' => intdiv($booking->discount, $count) + ($i === 0 ? $booking->discount % $count : 0),
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    private function orderId(Booking $booking, Payment $payment): string
    {
        return $booking->code.'-'.$payment->id;
    }

    private function gateway(): QrisGateway
    {
        if (! PaymentMethods::qrisEnabled()) {
            throw new InvalidArgumentException('QRIS otomatis sedang tidak tersedia. Pakai transfer manual ya.');
        }

        return PaymentMethods::gateway();
    }
}
