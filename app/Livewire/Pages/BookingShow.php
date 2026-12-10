<?php

namespace App\Livewire\Pages;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\Payments\PaymentGatewayException;
use App\Services\PaymentService;
use App\Services\QrisPaymentService;
use App\Support\PaymentMethods;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class BookingShow extends Component
{
    use WithFileUploads;

    public Booking $booking;

    /** @var TemporaryUploadedFile|null */
    public $proof = null;

    public ?string $error = null;

    /** Jawaban tombol "Cek status pembayaran" kalau uangnya belum masuk. */
    public ?string $statusNotice = null;

    public function mount(Booking $booking): void
    {
        $this->booking = $booking;
    }

    /** Dipanggil wire:poll dan saat hitung mundur habis. */
    public function refreshStatus(BookingService $service, QrisPaymentService $qris): void
    {
        $payment = $this->booking->payment()->first();

        // Cadangan kalau webhook gateway telat: tanya status langsung (dibatasi tiap beberapa detik).
        if ($payment?->isGateway()) {
            $qris->sync($payment);
        }

        $service->releaseExpiredHolds();
        $this->booking->refresh();
        $this->booking->unsetRelation('payment');
    }

    /** Tombol "Cek status pembayaran". */
    public function checkStatus(BookingService $service, QrisPaymentService $qris): void
    {
        $this->refreshStatus($service, $qris);

        $this->statusNotice = $this->booking->isHoldActive()
            ? 'Pembayaran belum masuk. Kalau baru saja bayar, tunggu sebentar lalu cek lagi.'
            : null;
    }

    public function payWithQris(QrisPaymentService $qris): void
    {
        try {
            $qris->start($this->booking);
            $this->reset('error');
        } catch (PaymentGatewayException) {
            $this->error = 'QRIS otomatis sedang gangguan. Coba lagi sebentar, atau pakai transfer manual.';
        } catch (InvalidArgumentException $e) {
            $this->error = $e->getMessage();
        }

        $this->booking->refresh();
        $this->booking->unsetRelation('payment');
    }

    public function payManually(QrisPaymentService $qris): void
    {
        try {
            $qris->switchToManual($this->booking);
            $this->reset('error');
        } catch (InvalidArgumentException $e) {
            $this->error = $e->getMessage();
        }

        $this->booking->refresh();
        $this->booking->unsetRelation('payment');
    }

    /** Hanya muncul di lokal dengan PAYMENT_GATEWAY=fake. */
    public function simulatePaid(QrisPaymentService $qris): void
    {
        $payment = $this->booking->payment()->first();

        if ($payment?->hasActiveQr() && PaymentMethods::canSimulate()) {
            $qris->simulatePaid($payment);
        }

        $this->booking->refresh();
        $this->booking->unsetRelation('payment');
    }

    public function submitProof(PaymentService $payments): void
    {
        $this->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proof.required' => 'Pilih foto / screenshot bukti transfer dulu.',
            'proof.image' => 'Bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof.mimes' => 'Bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        try {
            $payments->submitProof($this->booking, $this->proof);
            $this->reset('proof', 'error');
        } catch (InvalidArgumentException $e) {
            $this->error = $e->getMessage();
        }

        $this->booking->refresh();
    }

    public function cancel(BookingService $service): void
    {
        $this->booking->refresh();

        if ($this->booking->status === BookingStatus::AwaitingPayment) {
            $service->cancel($this->booking);
            $this->booking->refresh();
        }
    }

    public function render(): View
    {
        $this->booking->loadMissing(['venue', 'court']);
        $this->booking->load('payment');

        return view('livewire.pages.booking-show')->title('Booking '.$this->booking->code);
    }
}
