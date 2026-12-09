<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\UserRole;
use App\Enums\WaMessageType;
use App\Livewire\Booking\SlotPicker;
use App\Livewire\Pages\Account;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class PlayerAuthTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
    }

    private function fakeGoogle(string $id = '1001', string $email = 'budi@gmail.com', string $name = 'Budi Santoso'): void
    {
        $google = (new GoogleUser)->map([
            'id' => $id, 'email' => $email, 'name' => $name, 'avatar' => 'https://lh3.googleusercontent.com/a/x',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function book(string $phone, array $hours = [19]): Booking
    {
        return app(BookingService::class)->create($this->court, CarbonImmutable::parse('2026-12-10'), $hours, 'Budi', $phone, BookingSource::Platform);
    }

    /** Ambil kode OTP dari pesan WA terakhir (driver log). */
    private function lastOtp(): string
    {
        $body = WaMessage::where('type', WaMessageType::PhoneOtp)->latest('id')->value('body');
        preg_match('/\*(\d{6})\*/', $body, $m);

        return $m[1];
    }

    public function test_tamu_melihat_tombol_login_google_di_tab_saya(): void
    {
        $this->get('/akun')->assertOk()->assertSee('Masuk dengan Google')->assertSee('Booking tanpa akun tetap bisa');
    }

    public function test_tombol_disembunyikan_kalau_kredensial_belum_diisi(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/akun')->assertOk()->assertDontSee('Masuk dengan Google');
        $this->get('/auth/google')->assertNotFound();
    }

    public function test_redirect_ke_google(): void
    {
        $this->get('/auth/google')->assertRedirectContains('accounts.google.com');
    }

    public function test_login_pertama_membuat_akun_pemain_dan_menarik_booking_dari_perangkat_ini(): void
    {
        $booking = $this->book('6281234567890');
        $this->fakeGoogle();

        $this->withSession(['bookings' => [$booking->code]])
            ->get('/auth/google/callback?code=x&state=y')
            ->assertRedirect(route('account'));

        $user = User::where('email', 'budi@gmail.com')->first();
        $this->assertSame(UserRole::Player, $user->role);
        $this->assertSame('1001', $user->google_id);
        $this->assertNull($user->password);
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, $booking->fresh()->user_id);
    }

    public function test_login_ulang_memakai_akun_yang_sama(): void
    {
        $this->fakeGoogle();
        $this->get('/auth/google/callback?code=x');
        $this->post('/keluar')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->get('/auth/google/callback?code=x');
        $this->assertSame(1, User::count());
    }

    public function test_email_mitra_tidak_bisa_dipakai_login_pemain(): void
    {
        User::factory()->partner()->create(['email' => 'budi@gmail.com']);
        $this->fakeGoogle();

        $this->get('/auth/google/callback?code=x')->assertRedirect(route('account'))
            ->assertSessionHas('auth_error');
        $this->assertGuest();
    }

    public function test_pemain_tidak_bisa_masuk_panel_admin_maupun_mitra(): void
    {
        $player = User::factory()->player()->create();

        $this->actingAs($player)->get('/admin')->assertForbidden();
        $this->actingAs($player)->get('/mitra')->assertForbidden();
    }

    public function test_verifikasi_nomor_wa_lewat_otp_menautkan_booking_lama(): void
    {
        $old = $this->book('6281234567890', [10]);
        $other = $this->book('6289999999999', [12]);
        $player = User::factory()->player()->create();

        $page = Livewire::actingAs($player)->test(Account::class)
            ->set('phone', '0812 3456 7890')
            ->call('sendOtp')
            ->assertHasNoErrors()
            ->assertSet('pendingPhone', '6281234567890');

        // Sebelum OTP benar, booking belum tertaut.
        $this->assertNull($old->fresh()->user_id);

        $page->set('otp', '000000')->call('verifyOtp');
        if ($this->lastOtp() !== '000000') {
            $page->assertHasErrors('otp');
        }

        $page->set('otp', $this->lastOtp())->call('verifyOtp')
            ->assertHasNoErrors()
            ->assertSee('1 booking lama');

        $player->refresh();
        $this->assertSame('6281234567890', $player->phone);
        $this->assertNotNull($player->phone_verified_at);
        $this->assertSame($player->id, $old->fresh()->user_id);
        $this->assertNull($other->fresh()->user_id);
    }

    public function test_otp_hangus_setelah_terlalu_banyak_salah(): void
    {
        $player = User::factory()->player()->create();
        $page = Livewire::actingAs($player)->test(Account::class)->set('phone', '081234567890')->call('sendOtp');
        $real = $this->lastOtp();
        $wrong = $real === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $_) {
            $page->set('otp', $wrong)->call('verifyOtp');
        }

        $page->assertSet('pendingPhone', null);
        $page->set('otp', $real)->call('verifyOtp')->assertHasErrors('otp');
        $this->assertNull($player->fresh()->phone_verified_at);
    }

    public function test_nomor_yang_sudah_terverifikasi_di_akun_lain_ditolak(): void
    {
        User::factory()->player()->create(['phone' => '6281234567890', 'phone_verified_at' => now()]);
        $player = User::factory()->player()->create();

        Livewire::actingAs($player)->test(Account::class)
            ->set('phone', '081234567890')->call('sendOtp')
            ->assertHasErrors('phone');
    }

    public function test_booking_saat_login_tersimpan_di_akun_dan_terlihat_di_perangkat_lain(): void
    {
        $player = User::factory()->player()->create(['name' => 'Budi', 'phone' => '6281234567890', 'phone_verified_at' => now()]);

        Livewire::actingAs($player)->test(SlotPicker::class, ['venue' => $this->court->venue])
            ->assertSet('name', 'Budi')
            ->assertSet('phone', '0812-3456-7890')
            ->call('selectDate', '2026-12-10')
            ->call('pickHour', 19)
            ->call('openCheckout')
            ->call('book');

        $booking = Booking::first();
        $this->assertSame($player->id, $booking->user_id);

        // Sesi baru (HP lain) tanpa daftar booking di sesi: tetap muncul karena terikat akun.
        $this->actingAs($player)->withSession(['bookings' => []])->get('/booking')->assertOk()->assertSee($booking->code);
    }

    public function test_tamu_tetap_bisa_booking_tanpa_login(): void
    {
        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->call('selectDate', '2026-12-10')->call('pickHour', 19)->call('openCheckout')
            ->set('name', 'Andi')->set('phone', '081111111111')
            ->call('book');

        $this->assertNull(Booking::first()->user_id);
        $this->get('/booking')->assertSee('Masuk dengan Google');
    }
}
