<?php

namespace App\Livewire\Pages;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\PaymentService;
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

    public function mount(Booking $booking): void
    {
        $this->booking = $booking;
    }

    /** Dipanggil wire:poll dan saat hitung mundur habis. */
    public function refreshStatus(BookingService $service): void
    {
        $service->releaseExpiredHolds();
        $this->booking->refresh();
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
