<?php

namespace App\Livewire\Pages;

use App\Support\PaymentMethods;
use App\Support\SupportContact;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Panduan singkat cara booking & bayar, dibuka dari bagian Bantuan di tab "Saya". */
#[Layout('layouts.app')]
class Guide extends Component
{
    public function render(): View
    {
        return view('livewire.pages.guide', [
            'qris' => PaymentMethods::qrisEnabled(),
            'manual' => PaymentMethods::manualEnabled(),
            'holdMinutes' => config('booking.hold_minutes'),
            'verificationMinutes' => config('booking.verification_minutes'),
            'maxHours' => config('booking.max_hours'),
            'daysAhead' => config('booking.days_ahead'),
            'serviceFee' => config('booking.service_fee'),
            'chatUrl' => SupportContact::chatUrl('Halo admin Suroboyo Sport, saya mau tanya soal booking.'),
            'hours' => SupportContact::hours(),
        ])->title('Cara booking & bayar');
    }
}
