<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\WaMessageType;
use App\Exceptions\InvalidPromoCodeException;
use App\Filament\Admin\Resources\Bookings\Pages\ListBookings;
use App\Filament\Admin\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Admin\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Filament\Admin\Resources\Settlements\Pages\ListSettlements;
use App\Filament\Admin\Resources\Settlements\Pages\ViewSettlement;
use App\Livewire\Booking\SlotPicker;
use App\Models\Booking;
use App\Models\Court;
use App\Models\PromoCode;
use App\Models\Settlement;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\SettlementService;
use App\Services\VenueBookingService;
use App\Support\ErrorAlerter;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AdminSettlementTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30')); // Rabu
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
        $this->court->venue->update(['whatsapp' => '081122223333', 'bank_name' => 'BCA', 'bank_account_number' => '1234567890', 'bank_account_name' => 'Arena']);
        $this->admin = User::factory()->admin()->create();
    }

    private function book(array $hours = [19], string $date = '2026-12-10', ?string $code = null, string $phone = '6281234567890', BookingSource $source = BookingSource::Platform): Booking
    {
        return app(BookingService::class)->create($this->court, CarbonImmutable::parse($date), $hours, 'Budi', $phone, $source, $code);
    }

    private function pay(Booking $booking): Booking
    {
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->image('b.jpg'));
        app(PaymentService::class)->approve($booking->fresh(), $this->admin);

        return $booking->fresh();
    }

    public function test_fixed_and_percent_codes_are_paid_by_platform_not_venue(): void
    {
        PromoCode::factory()->create(['code' => 'HEMAT10', 'discount_value' => 10000]);
        PromoCode::factory()->create(['code' => 'ITS', 'discount_type' => PromoCode::PERCENT, 'discount_value' => 50, 'max_discount' => 30000]);

        $fixed = $this->book([19], code: 'hemat10');
        $this->assertSame(10000, $fixed->code_discount);
        $this->assertSame(100000 - 10000 + 3000, $fixed->total);
        $this->assertSame(5000, $fixed->commission); // komisi tetap dari harga sewa
        $this->assertSame(95000, $fixed->venueAmount());

        $percent = $this->book([20], code: 'ITS', phone: '6281200000001');
        $this->assertSame(30000, $percent->code_discount); // 50% dibatasi maks 30rb
        $this->assertSame('ITS', $percent->promoCode->code);
    }

    public function test_code_rules_quota_per_phone_period_and_active(): void
    {
        PromoCode::factory()->create(['code' => 'KUOTA', 'quota' => 2, 'per_phone_limit' => 1]);
        PromoCode::factory()->create(['code' => 'LAMA', 'ends_on' => '2026-12-08']);
        PromoCode::factory()->create(['code' => 'MATI', 'is_active' => false]);

        $first = $this->book([9 + 1], code: 'KUOTA');
        $this->assertException(fn () => $this->book([11], code: 'KUOTA'), 'sudah memakai kode promo');

        $this->book([12], code: 'KUOTA', phone: '6281200000002');
        $this->assertException(fn () => $this->book([13], code: 'KUOTA', phone: '6281200000003'), 'Kuota kode promo ini sudah habis');

        // Booking batal mengembalikan kuota.
        app(BookingService::class)->cancel($first);
        $this->assertSame(10000, $this->book([14], code: 'KUOTA', phone: '6281200000003')->code_discount);

        $this->assertException(fn () => $this->book([15], code: 'LAMA'), 'sedang tidak berlaku');
        $this->assertException(fn () => $this->book([16], code: 'MATI'), 'tidak ditemukan');
        $this->assertException(fn () => $this->book([17], code: 'NGAWUR'), 'tidak ditemukan');
    }

    private function assertException(callable $fn, string $message): void
    {
        try {
            $fn();
            $this->fail("Seharusnya gagal: {$message}");
        } catch (InvalidPromoCodeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_player_applies_code_at_checkout(): void
    {
        PromoCode::factory()->create(['code' => 'FUTSALITS', 'discount_value' => 15000]);

        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->call('selectDate', '2026-12-10')
            ->call('pickHour', 19)
            ->call('openCheckout')
            ->set('promoInput', 'salah')->call('applyPromo')->assertSee('Kode promo tidak ditemukan')
            ->set('promoInput', 'futsalits')->call('applyPromo')
            ->assertSet('promoCode', 'FUTSALITS')
            ->assertSee('-Rp15.000')
            ->assertSee('Rp88.000') // 100.000 - 15.000 + 3.000
            ->set('name', 'Budi')->set('phone', '0812 3456 7890')
            ->call('book');

        $this->assertSame(15000, Booking::sole()->code_discount);
    }

    public function test_admin_creates_promo_code(): void
    {
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(ManagePromoCodes::class)
            ->callAction('create', ['code' => 'komunitasrt', 'discount_type' => PromoCode::FIXED, 'discount_value' => 5000, 'per_phone_limit' => 2, 'starts_on' => '2026-12-09', 'is_active' => true])
            ->assertHasNoActionErrors();

        $this->assertSame('KOMUNITASRT', PromoCode::sole()->code);
    }

    public function test_refund_releases_slot_and_is_listed(): void
    {
        $booking = $this->pay($this->book());
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(ViewBooking::class, ['record' => $booking->code])
            ->callAction('refund', ['amount' => 50000, 'note' => 'Lapangan banjir'])
            ->assertHasNoActionErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Refunded, $booking->status);
        $this->assertSame(50000, $booking->refund_amount);
        $this->assertCount(0, app(BookingService::class)->takenHours($this->court, CarbonImmutable::parse('2026-12-10')));

        Livewire::test(ListBookings::class)->set('activeTab', 'refund')->assertCanSeeTableRecords([$booking]);
    }

    public function test_weekly_settlement_groups_online_paid_bookings_and_is_idempotent(): void
    {
        $platform = $this->pay($this->book([19], '2026-12-10'));                       // venue 95.000
        $loyal = $this->pay($this->book([20], '2026-12-11', source: BookingSource::VenueLink, phone: '6281200000009')); // 100.000
        $refunded = $this->pay($this->book([21], '2026-12-12', phone: '6281200000010'));
        app(PaymentService::class)->refund($refunded, $this->admin, 103000, 'Batal');
        $this->pay($this->book([19], '2026-12-14', phone: '6281200000011'));            // minggu depan
        $staff = User::factory()->partner()->create(['venue_id' => $this->court->venue_id]);
        app(VenueBookingService::class)->createOffline($staff, $this->court, today(), [12], 'Walk-in', null);

        $this->travelTo(CarbonImmutable::parse('2026-12-14 01:00'));
        $this->artisan('settlements:generate')->assertSuccessful();
        $this->artisan('settlements:generate')->assertSuccessful();
        // Jalan ulang setelah ada booking lama yang baru masuk: tetap satu settlement per venue per minggu.
        Booking::whereKey($platform->id)->update(['settlement_id' => null]);
        $this->artisan('settlements:generate')->assertSuccessful();

        $s = Settlement::sole();
        $this->assertSame('2026-12-07', $s->period_start->toDateString());
        $this->assertSame(2, $s->bookings_count);
        $this->assertSame(200000, $s->gross);
        $this->assertSame(5000, $s->commission);
        $this->assertSame(195000, $s->net);
        $this->assertEqualsCanonicalizing([$platform->id, $loyal->id], $s->bookings->pluck('id')->all());
    }

    public function test_late_booking_goes_to_next_settlement_once_previous_is_transferred(): void
    {
        $this->pay($this->book([19], '2026-12-10'));
        app(SettlementService::class)->generate(CarbonImmutable::parse('2026-12-10'));
        $first = Settlement::sole();
        app(SettlementService::class)->markTransferred($first, $this->admin, 'settlement-proofs/a.jpg');

        // Booking minggu lalu yang baru lunas belakangan.
        $late = $this->book([20], '2026-12-10', phone: '6281200000012');
        $this->pay($late);
        app(SettlementService::class)->generate(CarbonImmutable::parse('2026-12-16'));

        $this->assertSame(1, $first->fresh()->bookings_count);
        $this->assertSame(Settlement::whereDate('period_start', '2026-12-14')->sole()->id, $late->fresh()->settlement_id);
    }

    public function test_refund_after_transfer_is_refused_and_before_transfer_updates_settlement(): void
    {
        $a = $this->pay($this->book([19], '2026-12-10'));
        $b = $this->pay($this->book([20], '2026-12-10', phone: '6281200000013'));
        app(SettlementService::class)->generate(CarbonImmutable::parse('2026-12-10'));
        $s = Settlement::sole();
        $this->assertSame(2, $s->bookings_count);

        app(PaymentService::class)->refund($b->fresh(), $this->admin, 1000, 'Sebagian');
        $this->assertSame(1, $s->fresh()->bookings_count);

        app(SettlementService::class)->markTransferred($s->fresh(), $this->admin, 'settlement-proofs/a.jpg');
        $this->expectException(InvalidArgumentException::class);
        app(PaymentService::class)->refund($a->fresh(), $this->admin, 1000, 'Telat');
    }

    public function test_admin_marks_transferred_with_proof_and_venue_sees_it(): void
    {
        $this->pay($this->book([19], '2026-12-10'));
        app(SettlementService::class)->generate(CarbonImmutable::parse('2026-12-10'));
        $s = Settlement::sole();

        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
        Livewire::test(ViewSettlement::class, ['record' => $s->id])
            ->callAction('markTransferred', ['proof_path' => UploadedFile::fake()->image('transfer.jpg'), 'note' => 'BCA ok'])
            ->assertHasNoActionErrors();

        $s->refresh();
        $this->assertTrue($s->isTransferred());
        $this->assertNotNull($s->proof_path);
        $wa = WaMessage::where('type', WaMessageType::SettlementTransferred)->sole();
        $this->assertSame('6281122223333', $wa->recipient);
        $this->assertStringContainsString('Rp95.000', $wa->body);

        $staff = User::factory()->partner()->create(['venue_id' => $this->court->venue_id]);
        $other = User::factory()->partner()->create(['venue_id' => Court::factory()->create()->venue_id]);
        $this->actingAs($staff)->get('/mitra/settlement')->assertOk()->assertSee('Ditransfer')->assertSee('Rp95.000');
        $this->actingAs($staff)->get($s->proofUrl())->assertOk();
        $this->actingAs($other)->get($s->proofUrl())->assertForbidden();
    }

    public function test_exports_csv(): void
    {
        $this->pay($this->book([19], '2026-12-10', code: null));
        app(SettlementService::class)->generate(CarbonImmutable::parse('2026-12-10'));
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');

        Livewire::test(ListBookings::class)->set('activeTab', 'semua')->callAction('export')->assertFileDownloaded();
        Livewire::test(ListSettlements::class)->callAction('export')->assertFileDownloaded();
    }

    public function test_settlement_is_scheduled_every_monday(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'settlements:generate'));

        $this->assertNotNull($event);
        $this->assertSame('0 1 * * 1', $event->expression);
    }

    public function test_errors_alert_admin_on_whatsapp_at_most_once_per_window(): void
    {
        config(['whatsapp.admin_target' => '120363000@g.us', 'whatsapp.alert_errors_in_dev' => true]);

        $e = new RuntimeException('Database mati');
        ErrorAlerter::report($e);
        ErrorAlerter::report($e);

        $alert = WaMessage::where('type', WaMessageType::ErrorAlert)->sole();
        $this->assertSame('120363000@g.us', $alert->recipient);
        $this->assertStringContainsString('Database mati', $alert->body);
    }

    /** Satu siklus penuh: booking → bayar manual → approve → main → settlement → transfer ke venue. */
    public function test_full_cycle_end_to_end(): void
    {
        $staff = User::factory()->partner()->create(['venue_id' => $this->court->venue_id]);

        // Pemain booking & bayar.
        $booking = $this->book([19], '2026-12-10');
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->image('bukti.jpg'));
        $this->assertSame(BookingStatus::AwaitingVerification, $booking->fresh()->status);

        // Admin approve → WA e-tiket ke pemain & venue.
        app(PaymentService::class)->approve($booking->fresh(), $this->admin);
        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertSame(2, $booking->waMessages()->count());
        $this->get($booking->ticketUrl())->assertOk()->assertSee('Lunas · berlaku');

        // Main: penjaga venue scan tiket & tandai datang.
        $this->travelTo(CarbonImmutable::parse('2026-12-10 18:55'));
        app(VenueBookingService::class)->checkIn($staff, $booking);
        $this->assertNotNull($booking->fresh()->checked_in_at);

        // Senin: settlement dibuat otomatis, admin transfer, venue melihat status.
        $this->travelTo(CarbonImmutable::parse('2026-12-14 01:00'));
        $this->artisan('settlements:generate')->assertSuccessful();
        $settlement = Settlement::sole();
        $this->assertSame($booking->venueAmount(), $settlement->net);

        app(SettlementService::class)->markTransferred($settlement, $this->admin, 'settlement-proofs/bukti.jpg');
        $this->actingAs($staff)->get('/mitra/settlement')->assertOk()->assertSee('Ditransfer 14 Des');
    }
}
