<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Promo;
use App\Models\PromoCode;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PromoNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30')); // Rabu
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
    }

    private function book(array $hours = [19], string $date = '2026-12-10'): Booking
    {
        return app(BookingService::class)->create($this->court, CarbonImmutable::parse($date), $hours, 'Budi', '081234567890', BookingSource::Platform);
    }

    public function test_tab_promo_bisa_dibuka_dan_menampilkan_promo_jam_sepi(): void
    {
        Promo::factory()->create(['venue_id' => $this->court->venue_id, 'name' => 'Siang hemat', 'days' => [1, 2, 3, 4, 5], 'start_hour' => 10, 'end_hour' => 15, 'discount_percent' => 25]);

        $this->get('/promo')->assertOk()
            ->assertSee('Jam sepi hari ini')
            ->assertSee('Siang hemat')
            ->assertSee('-25%')
            ->assertSee('Sen–Jum');
    }

    public function test_hanya_kode_promo_publik_yang_aktif_yang_tampil(): void
    {
        PromoCode::factory()->create(['code' => 'MAINHEMAT', 'discount_value' => 10000, 'is_public' => true]);
        PromoCode::factory()->create(['code' => 'RAHASIAITS', 'discount_value' => 10000, 'is_public' => false]);
        PromoCode::factory()->create(['code' => 'LEWAT', 'discount_value' => 10000, 'is_public' => true, 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30']);

        $this->get('/promo')->assertOk()
            ->assertSee('MAINHEMAT')
            ->assertDontSee('RAHASIAITS')
            ->assertDontSee('LEWAT');
    }

    public function test_menu_bawah_dan_beranda_mengarah_ke_promo_dan_notifikasi(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(route('promos.index'), false)
            ->assertSee(route('notifications.index'), false);
    }

    public function test_tamu_melihat_notifikasi_dari_booking_di_browser_dan_badge_hilang_setelah_dibuka(): void
    {
        $booking = $this->book();
        $this->withSession(['bookings' => [$booking->code]]);

        $this->get('/')->assertOk()->assertSee('1 belum dibaca');

        $this->get('/notifikasi')->assertOk()
            ->assertSee('Booking '.$booking->code.' dibuat')
            ->assertSee('Bayar sebelum');

        $this->get('/')->assertOk()->assertDontSee('belum dibaca');
    }

    public function test_pemain_login_dapat_notifikasi_lunas_ditolak_dan_pengingat_main(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player, 'name' => 'Budi Santoso']);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payments = app(PaymentService::class);

        $paid = $this->book([19]);
        $paid->update(['user_id' => $player->id]);
        $payments->submitProof($paid, UploadedFile::fake()->image('a.jpg'));
        $payments->approve($paid->fresh(), $admin);

        $rejected = $this->book([21]);
        $rejected->update(['user_id' => $player->id]);
        $payments->submitProof($rejected, UploadedFile::fake()->image('b.jpg'));
        $payments->reject($rejected->fresh(), $admin, 'Nominal kurang');

        $this->travelTo(CarbonImmutable::parse('2026-12-09 18:30'));

        $this->actingAs($player)->get('/notifikasi')->assertOk()
            ->assertSee('Lunas! E-tiket siap')
            ->assertSee('Nominal kurang')
            ->assertSee('Besok main jam 19.00')
            ->assertSee('Bukti bayar terkirim');

        $this->assertNotNull($player->fresh()->notifications_read_at);
    }

    public function test_tanpa_booking_notifikasi_kosong(): void
    {
        $this->get('/notifikasi')->assertOk()->assertSee('Belum ada kabar');
        $this->get('/')->assertOk()->assertDontSee('belum dibaca');
    }

    public function test_booking_saya_dibagi_tab_aktif_selesai_batal(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $paid = $this->book([19]);
        app(PaymentService::class)->submitProof($paid, UploadedFile::fake()->image('a.jpg'));
        app(PaymentService::class)->approve($paid->fresh(), $admin);
        $waiting = $this->book([21]);
        $cancelled = $this->book([15]);
        app(BookingService::class)->cancel($cancelled);
        session(['bookings' => [$paid->code, $waiting->code, $cancelled->code]]);

        $this->get('/booking')->assertOk()
            ->assertSee('Main berikutnya')
            ->assertSee($paid->code)
            ->assertSee('biar slot nggak lepas')
            ->assertDontSee($cancelled->code);

        $this->get('/booking?tab=batal')->assertOk()->assertSee('Batal')->assertDontSee('Main berikutnya');

        $this->travelTo(CarbonImmutable::parse('2026-12-11 08:00'));
        $this->get('/booking?tab=selesai')->assertOk()->assertSee('Selesai');
    }
}
