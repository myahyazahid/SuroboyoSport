<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Filament\Admin\Resources\Bookings\Pages\ListBookings;
use App\Filament\Admin\Resources\Bookings\Pages\ViewBooking;
use App\Livewire\Pages\BookingShow;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
    }

    private function book(array $hours = [19]): Booking
    {
        return app(BookingService::class)->create($this->court, CarbonImmutable::parse('2026-12-10'), $hours, 'Budi', '6281234567890', BookingSource::Platform);
    }

    private function submit(Booking $booking): Booking
    {
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->image('bukti.jpg'));

        return $booking->fresh();
    }

    public function test_booking_gets_manual_payment_with_unique_amount(): void
    {
        $a = $this->book([19]);
        $b = $this->book([20]);

        $this->assertSame(PaymentStatus::Pending, $a->payment->status);
        $this->assertSame('manual', $a->payment->method->value);
        $this->assertSame($a->total + $a->payment->unique_code, $a->payment->amount);
        $this->assertGreaterThanOrEqual(1, $a->payment->unique_code);
        // Total sama, nominal transfer harus beda supaya mutasi tidak tertukar.
        $this->assertNotSame($a->payment->amount, $b->payment->amount);
    }

    public function test_player_uploads_proof_and_hold_is_extended(): void
    {
        $booking = $this->book();

        Livewire::test(BookingShow::class, ['booking' => $booking])
            ->set('proof', UploadedFile::fake()->image('bukti.png'))
            ->call('submitProof')
            ->assertHasNoErrors()
            ->assertSee('Bukti transfer sudah kami terima');

        $booking->refresh();
        $this->assertSame(BookingStatus::AwaitingVerification, $booking->status);
        $this->assertSame(PaymentStatus::Submitted, $booking->payment->status);
        Storage::disk('local')->assertExists($booking->payment->proof_path);
        $this->assertEquals(now()->addMinutes(60), $booking->expires_at);

        // Lewat batas hold pembayaran awal: slot tetap dipegang karena pemain sudah bayar.
        $this->travel(30)->minutes();
        $this->artisan('bookings:release-expired');
        $this->assertSame(BookingStatus::AwaitingVerification, $booking->fresh()->status);
        $this->assertSame(1, $booking->slots()->count());
    }

    public function test_proof_must_be_an_image(): void
    {
        Livewire::test(BookingShow::class, ['booking' => $this->book()])
            ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
            ->call('submitProof')
            ->assertHasErrors('proof');
    }

    public function test_cannot_upload_after_hold_expired(): void
    {
        $booking = $this->book();
        $this->travel(16)->minutes();

        $this->expectException(\InvalidArgumentException::class);
        $this->submit($booking);
    }

    public function test_admin_approves_from_queue(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = $this->submit($this->book());
        $this->assertSame(1, $admin->notifications()->count());

        $this->actingAs($admin);
        Livewire::test(ListBookings::class)
            ->assertCanSeeTableRecords([$booking])
            ->callTableAction('approve', $booking);

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertNotNull($booking->paid_at);
        $this->assertSame(PaymentStatus::Approved, $booking->payment->status);
        $this->assertSame($admin->id, $booking->payment->verified_by);
        $this->assertSame(1, $booking->slots()->count());
    }

    public function test_admin_rejects_with_reason_and_slot_is_released(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = $this->submit($this->book());

        $this->actingAs($admin);
        Livewire::test(ViewBooking::class, ['record' => $booking->code])
            ->callAction('reject', ['preset' => 'Nominal transfer tidak sesuai', 'detail' => 'Kurang Rp10.000']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Rejected, $booking->status);
        $this->assertSame('Nominal transfer tidak sesuai. Kurang Rp10.000', $booking->payment->reject_reason);
        $this->assertSame(0, $booking->slots()->count());

        $this->get(route('bookings.show', $booking))->assertSee('Pembayaran ditolak')->assertSee('Kurang Rp10.000');

        // Slot bisa dibooking orang lain lagi.
        $this->assertSame(BookingStatus::AwaitingPayment, $this->book()->status);
    }

    public function test_cannot_approve_booking_that_is_not_awaiting_verification(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(PaymentService::class)->approve($this->book(), User::factory()->admin()->create());
    }

    public function test_expired_booking_voids_pending_payment(): void
    {
        $booking = $this->book();
        $this->travel(16)->minutes();
        $this->artisan('bookings:release-expired');

        $this->assertSame(PaymentStatus::Void, $booking->payment->fresh()->status);
    }

    public function test_proof_file_is_only_visible_to_admins(): void
    {
        $booking = $this->submit($this->book());
        $url = $booking->payment->proofUrl();

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->partner()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    }

    public function test_payment_page_shows_platform_account_from_settings(): void
    {
        Setting::putMany(['payment.bank_name' => 'BCA', 'payment.account_number' => '1234567890', 'payment.account_name' => 'Suroboyo Sport']);
        $booking = $this->book();

        $this->get(route('bookings.show', $booking))
            ->assertSee('1234567890')
            ->assertSee('Suroboyo Sport')
            ->assertSee('Unggah bukti transfer');
    }

    public function test_admin_saves_payment_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(\App\Filament\Admin\Pages\PaymentSettings::class)
            ->set('data.bank_name', 'BRI')
            ->set('data.account_number', '0099')
            ->set('data.account_name', 'PT Contoh')
            ->call('save');

        $this->assertSame('BRI', Setting::get('payment.bank_name'));
    }
}
