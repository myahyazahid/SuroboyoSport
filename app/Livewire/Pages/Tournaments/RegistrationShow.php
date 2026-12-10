<?php

namespace App\Livewire\Pages\Tournaments;

use App\Exceptions\TournamentException;
use App\Models\TournamentRegistration;
use App\Services\Payments\PaymentGatewayException;
use App\Services\TournamentRegistrationService;
use App\Support\PaymentMethods;
use App\Support\PlayerAuth;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Status pendaftaran + pembayaran. Hanya bisa dibuka kapten yang mendaftar. */
#[Layout('layouts.app')]
class RegistrationShow extends Component
{
    use WithFileUploads;

    public TournamentRegistration $registration;

    /** @var TemporaryUploadedFile|null */
    public $proof = null;

    public ?string $error = null;

    public function mount(TournamentRegistration $registration): void
    {
        abort_unless(PlayerAuth::player()?->id === $registration->user_id, 404);
        $this->registration = $registration;
    }

    public function refreshStatus(TournamentRegistrationService $service): void
    {
        $payment = $this->registration->payment()->first();
        if ($payment?->isGateway()) {
            $service->syncQris($payment);
        }

        $service->releaseExpiredHolds();
        $this->reload();
    }

    public function payWithQris(TournamentRegistrationService $service): void
    {
        $this->attempt(fn () => $service->startQris($this->registration), 'QRIS otomatis sedang gangguan. Coba lagi sebentar, atau pakai transfer manual.');
    }

    public function payManually(TournamentRegistrationService $service): void
    {
        $this->attempt(fn () => $service->switchToManual($this->registration));
    }

    public function simulatePaid(TournamentRegistrationService $service): void
    {
        $payment = $this->registration->payment()->first();
        if ($payment?->hasActiveQr() && PaymentMethods::canSimulate()) {
            $service->simulatePaid($payment);
        }
        $this->reload();
    }

    public function submitProof(TournamentRegistrationService $service): void
    {
        $this->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'proof.required' => 'Pilih foto / screenshot bukti transfer dulu.',
            'proof.image' => 'Bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof.mimes' => 'Bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $this->attempt(function () use ($service): void {
            $service->submitProof($this->registration, $this->proof);
            $this->reset('proof');
        });
    }

    public function cancel(TournamentRegistrationService $service): void
    {
        $this->attempt(fn () => $service->cancel($this->registration));
    }

    private function attempt(callable $fn, ?string $gatewayError = null): void
    {
        try {
            $fn();
            $this->reset('error');
        } catch (PaymentGatewayException) {
            $this->error = $gatewayError;
        } catch (TournamentException $e) {
            $this->error = $e->getMessage();
        }

        $this->reload();
    }

    private function reload(): void
    {
        $this->registration->refresh();
        $this->registration->unsetRelation('payment');
    }

    public function render(): View
    {
        $this->registration->loadMissing('tournament.venue');
        $this->registration->load('payment');

        return view('livewire.pages.tournaments.registration-show')->title('Pendaftaran '.$this->registration->code);
    }
}
