<?php

namespace App\Livewire\Pages;

use App\Exceptions\PlayerAccountException;
use App\Models\User;
use App\Services\PlayerAccountService;
use App\Support\Phone;
use App\Support\PlayerAuth;
use App\Support\SupportContact;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Tab "Saya": login Google untuk tamu, profil + verifikasi nomor WA untuk pemain. */
#[Layout('layouts.app')]
class Account extends Component
{
    public string $phone = '';

    public string $otp = '';

    public ?string $pendingPhone = null;

    public ?string $notice = null;

    /** Lembar bawah verifikasi WhatsApp: terbuka/tertutup, dan langkah "berhasil". */
    public bool $sheet = false;

    public bool $sheetDone = false;

    public function mount(PlayerAccountService $accounts): void
    {
        if ($player = PlayerAuth::player()) {
            $this->pendingPhone = $accounts->pendingPhone($player);
            $this->phone = $player->phone
                ? Phone::display($player->phone)
                : (string) session('customer.phone_display', '');
        }
    }

    public function sendOtp(PlayerAccountService $accounts): void
    {
        $player = $this->player();
        $this->resetErrorBag();
        $phone = Phone::normalize($this->phone);

        if (! $phone) {
            $this->addError('phone', 'Nomor WhatsApp belum benar. Contoh: 0812 3456 7890.');

            return;
        }

        try {
            $accounts->sendOtp($player, $phone);
        } catch (PlayerAccountException $e) {
            $this->addError('phone', $e->getMessage());

            return;
        }

        $this->pendingPhone = $phone;
        $this->otp = '';
        $this->notice = null;
        $this->sheet = true;
        $this->sheetDone = false;
    }

    public function verifyOtp(PlayerAccountService $accounts): void
    {
        $player = $this->player();
        $this->resetErrorBag();

        if (! preg_match('/^\d{6}$/', trim($this->otp))) {
            $this->addError('otp', 'Kode terdiri dari 6 angka.');

            return;
        }

        try {
            $linked = $accounts->verifyOtp($player, $this->otp);
        } catch (PlayerAccountException $e) {
            $this->addError('otp', $e->getMessage());
            $this->pendingPhone = $accounts->pendingPhone($player);

            return;
        }

        $player->refresh();
        session(['customer.name' => $player->name, 'customer.phone_display' => Phone::display($player->phone)]);
        $this->pendingPhone = null;
        $this->otp = '';
        $this->sheet = true;
        $this->sheetDone = true;
        $this->notice = $linked > 0
            ? "Nomor terverifikasi. {$linked} booking lama dengan nomor ini sudah masuk ke akunmu."
            : 'Nomor WhatsApp terverifikasi.';
    }

    public function cancelOtp(PlayerAccountService $accounts): void
    {
        $accounts->cancelOtp($this->player());
        $this->pendingPhone = null;
        $this->otp = '';
        $this->resetErrorBag();
    }

    public function openSheet(): void
    {
        $this->resetErrorBag();
        $this->sheet = true;
        $this->sheetDone = false;
    }

    public function closeSheet(): void
    {
        $this->sheet = false;
        $this->sheetDone = false;
        $this->notice = null;
        $this->resetErrorBag();
    }

    private function player(): User
    {
        $player = PlayerAuth::player();
        abort_unless($player, 403);

        return $player;
    }

    public function render(): View
    {
        $player = PlayerAuth::player();
        $staff = ! $player ? Auth::user() : null;

        return view('livewire.pages.account', [
            'player' => $player,
            'staff' => $staff,
            'googleEnabled' => PlayerAuth::googleEnabled(),
            'chatUrl' => SupportContact::chatUrl(),
            'supportHours' => SupportContact::hours(),
            'deviceBookings' => count(session('bookings', [])),
            'stats' => $player ? [
                'total' => $player->bookings()->count(),
                'paid' => $player->bookings()->whereNotNull('paid_at')->count(),
            ] : null,
        ])->title('Akun saya');
    }
}
