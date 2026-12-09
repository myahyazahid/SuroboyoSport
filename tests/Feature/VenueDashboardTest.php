<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Filament\Mitra\Pages\Schedule;
use App\Filament\Mitra\Pages\Settlement;
use App\Filament\Mitra\Resources\Bookings\Pages\ListBookings;
use App\Filament\Mitra\Resources\Promos\Pages\CreatePromo;
use App\Livewire\Booking\SlotPicker;
use App\Livewire\Pages\TicketShow;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Promo;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\VenueBookingService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class VenueDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
        // Rabu, 9 Des 2026 09:30
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
        $this->staff = User::factory()->partner()->create(['venue_id' => $this->court->venue_id]);
        Filament::setCurrentPanel('mitra');
    }

    private function service(): VenueBookingService
    {
        return app(VenueBookingService::class);
    }

    private function paidOnline(array $hours = [19], string $date = '2026-12-10', BookingSource $source = BookingSource::Platform): Booking
    {
        $booking = app(BookingService::class)->create($this->court, CarbonImmutable::parse($date), $hours, 'Budi', '6281234567890', $source);
        app(PaymentService::class)->submitProof($booking, UploadedFile::fake()->image('b.jpg'));
        app(PaymentService::class)->approve($booking->fresh(), User::factory()->admin()->create());

        return $booking->fresh();
    }

    public function test_offline_booking_is_paid_without_fees_and_blocks_the_slot_for_players(): void
    {
        $booking = $this->service()->createOffline($this->staff, $this->court, today(), [9, 10], 'Pak RT', '6281111111111', 'DP 50rb');

        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertSame(BookingSource::Offline, $booking->source);
        $this->assertSame(0, $booking->service_fee);
        $this->assertSame(0, $booking->commission);
        $this->assertSame([9, 10], $booking->slots()->pluck('start_hour')->all());

        // Jam 09:00 sedang berjalan tetap bisa dicatat (walk-in), pemain tidak bisa booking jam 10.
        $this->expectException(SlotUnavailableException::class);
        app(BookingService::class)->create($this->court, today(), [10], 'Budi', '6281234567890', BookingSource::Platform);
    }

    public function test_block_and_unblock_slot(): void
    {
        $block = $this->service()->block($this->staff, $this->court, today(), [12, 13, 14], 'Perbaikan lampu');

        $this->assertSame(BookingStatus::Blocked, $block->status);
        $this->assertSame([12, 13, 14], app(BookingService::class)->takenHours($this->court, today())->sort()->values()->all());

        $this->service()->cancel($this->staff, $block);

        $this->assertSame(BookingStatus::Cancelled, $block->fresh()->status);
        $this->assertCount(0, app(BookingService::class)->takenHours($this->court, today()));
    }

    public function test_staff_cannot_touch_other_venues_or_cancel_online_bookings(): void
    {
        $other = User::factory()->partner()->create(['venue_id' => Court::factory()->create()->venue_id]);
        $online = $this->paidOnline();

        try {
            $this->service()->createOffline($other, $this->court, today(), [12], 'X', null);
            $this->fail('Staf venue lain seharusnya ditolak');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $this->service()->cancel($this->staff, $online);
    }

    public function test_check_in_by_code_or_ticket_link(): void
    {
        $booking = $this->paidOnline();

        $this->assertTrue($this->service()->find($this->staff, strtolower($booking->code))->is($booking));
        $this->assertTrue($this->service()->find($this->staff, $booking->ticketUrl())->is($booking));

        $this->service()->checkIn($this->staff, $booking);
        $this->assertNotNull($booking->fresh()->checked_in_at);

        $this->expectExceptionMessage('sudah ditandai datang');
        $this->service()->checkIn($this->staff, $booking->fresh());
    }

    public function test_staff_checks_in_from_scanned_ticket_page_but_players_cannot(): void
    {
        $booking = $this->paidOnline();

        Livewire::test(TicketShow::class, ['booking' => $booking])->assertDontSee('Mode penjaga venue');

        $this->actingAs($this->staff);
        Livewire::test(TicketShow::class, ['booking' => $booking])
            ->assertSee('Mode penjaga venue')
            ->call('checkIn')
            ->assertSee('Sudah datang jam 09:30');
    }

    public function test_schedule_page_creates_offline_booking_and_block_from_empty_slot(): void
    {
        $this->actingAs($this->staff);

        Livewire::test(Schedule::class)
            ->assertSee($this->court->name)
            ->callAction('fillSlot', ['mode' => 'offline', 'hours' => 2, 'name' => 'Tim Karang Taruna', 'phone' => '0812 2222 3333'], ['court' => $this->court->id, 'hour' => 15])
            ->assertHasNoActionErrors()
            ->callAction('fillSlot', ['mode' => 'block', 'hours' => 1, 'note' => 'Turnamen RT'], ['court' => $this->court->id, 'hour' => 20])
            ->assertHasNoActionErrors()
            ->assertSee('Tim Karang Taruna')
            ->assertSee('Turnamen RT');

        $offline = Booking::where('customer_name', 'Tim Karang Taruna')->sole();
        $this->assertSame('6281222223333', $offline->customer_phone);
        $this->assertSame(17, $offline->end_hour);
        $this->assertSame(BookingStatus::Blocked, Booking::where('note', 'Turnamen RT')->sole()->status);
    }

    public function test_schedule_lookup_opens_booking_and_checks_in(): void
    {
        $booking = $this->paidOnline();
        $this->actingAs($this->staff);

        Livewire::test(Schedule::class)
            ->set('lookup', $booking->code)
            ->call('findBooking')
            ->assertSet('date', '2026-12-10')
            ->assertActionMounted('bookingDetail')
            ->callMountedAction(['do' => 'checkIn']);

        $this->assertNotNull($booking->fresh()->checked_in_at);

        Livewire::test(Schedule::class)->set('lookup', 'SSXXXXXXX')->call('findBooking')
            ->assertSee('Kode booking tidak ditemukan');
    }

    public function test_promo_discounts_eligible_slots_and_commission_is_after_discount(): void
    {
        Promo::factory()->create(['venue_id' => $this->court->venue_id, 'days' => [4], 'start_hour' => 10, 'end_hour' => 12, 'discount_percent' => 25]);

        $quote = app(BookingService::class)->quote($this->court, CarbonImmutable::parse('2026-12-10'), [11, 12], BookingSource::Platform);

        $this->assertSame([11 => 25000, 12 => 0], $quote['discounts']);
        $this->assertSame(25000, $quote['discount']);
        $this->assertSame(200000 - 25000 + 3000, $quote['total']);
        $this->assertSame((int) round(175000 * 0.05), $quote['commission']);

        // Rabu tidak termasuk hari promo; booking offline tidak dapat promo.
        $this->assertSame(0, app(BookingService::class)->quote($this->court, CarbonImmutable::parse('2026-12-09'), [11], BookingSource::Platform)['discount']);
        $this->assertSame(0, app(BookingService::class)->quote($this->court, CarbonImmutable::parse('2026-12-10'), [11], BookingSource::Offline)['discount']);

        $booking = app(BookingService::class)->create($this->court, CarbonImmutable::parse('2026-12-10'), [11], 'Budi', '6281234567890', BookingSource::Platform);
        $this->assertSame(25000, $booking->discount);
        $this->assertSame(25000, $booking->slots()->sole()->discount);
    }

    public function test_promo_respects_courts_period_and_active_flag(): void
    {
        $otherCourt = Court::factory()->openDaily()->create(['venue_id' => $this->court->venue_id]);
        $promo = Promo::factory()->create([
            'venue_id' => $this->court->venue_id, 'days' => [1, 2, 3, 4, 5, 6, 7], 'start_hour' => 8, 'end_hour' => 23,
            'court_ids' => [(string) $otherCourt->id], 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-11',
        ]);
        $d = fn (string $date) => CarbonImmutable::parse($date);

        $this->assertFalse($promo->appliesTo($this->court->id, $d('2026-12-10'), 12));
        $this->assertTrue($promo->appliesTo($otherCourt->id, $d('2026-12-10'), 12));
        $this->assertFalse($promo->appliesTo($otherCourt->id, $d('2026-12-09'), 12));
        $this->assertFalse($promo->appliesTo($otherCourt->id, $d('2026-12-12'), 12));

        $promo->update(['is_active' => false]);
        $this->assertFalse($promo->fresh()->appliesTo($otherCourt->id, $d('2026-12-10'), 12));
    }

    public function test_player_grid_shows_promo_price_and_home_lists_today_promos(): void
    {
        Promo::factory()->create(['venue_id' => $this->court->venue_id, 'name' => 'Main siang hemat', 'days' => [3], 'start_hour' => 10, 'end_hour' => 13, 'discount_percent' => 20]);

        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->assertSee('-20%')
            ->assertSee('Rp80.000')
            ->call('pickHour', 11)
            ->assertSee('Rp100.000'); // harga coret di bar bawah

        $this->get('/')->assertOk()
            ->assertSee('Promo jam sepi hari ini')
            ->assertSee('Main siang hemat')
            ->assertSee('3 slot kosong');
    }

    public function test_staff_creates_promo_for_own_venue(): void
    {
        $this->actingAs($this->staff);

        Livewire::test(CreatePromo::class)
            ->fillForm([
                'name' => 'Pagi ceria', 'discount_percent' => 30, 'days' => [1, 2], 'start_hour' => 8, 'end_hour' => 11,
                'starts_on' => '2026-12-09', 'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $promo = Promo::sole();
        $this->assertSame($this->court->venue_id, $promo->venue_id);
        $this->assertSame(30, $promo->discount_percent);

        Livewire::test(CreatePromo::class)
            ->fillForm(['name' => 'Salah', 'discount_percent' => 20, 'days' => [1], 'start_hour' => 12, 'end_hour' => 10, 'starts_on' => '2026-12-09'])
            ->call('create')
            ->assertHasFormErrors(['end_hour']);
    }

    public function test_dashboard_settlement_and_booking_list(): void
    {
        $platform = $this->paidOnline([19], '2026-12-10');                          // komisi 5%
        $this->paidOnline([20], '2026-12-10', BookingSource::VenueLink);            // komisi 0%
        $this->service()->createOffline($this->staff, $this->court, today(), [12], 'Walk-in', null);
        $this->service()->block($this->staff, $this->court, today(), [13], 'Servis');

        $this->actingAs($this->staff);

        // Hari ini: 1 booking (offline), 1 dari 14 jam buka terisi (blokir tidak dihitung).
        $this->get('/mitra')->assertOk()
            ->assertSee('Booking hari ini')
            ->assertSee('1 dari 14 jam terisi')
            ->assertSee('Walk-in')
            ->assertSee('Rp'.number_format(2 * 100000 - $platform->commission, 0, ',', '.'), false);

        $this->get(Settlement::getUrl())->assertOk()->assertSee('07 Des – 13 Des 2026');

        Livewire::test(ListBookings::class)
            ->assertCanSeeTableRecords([$platform])
            ->assertDontSee('Servis')
            ->callTableAction('checkIn', $platform);
        $this->assertNotNull($platform->fresh()->checked_in_at);
    }

    public function test_menu_is_limited_to_daily_work(): void
    {
        $this->actingAs($this->staff);

        $this->get('/mitra')->assertOk()
            ->assertSeeInOrder(['Beranda', 'Jadwal', 'Booking', 'Promo', 'Lapangan &amp; Harga', 'Settlement'], false);
        $this->get(Schedule::getUrl())->assertOk();
    }
}
