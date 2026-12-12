<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Livewire\Booking\SlotPicker;
use App\Livewire\Pages\BookingShow;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use App\Support\IndoDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private CarbonImmutable $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:30'));
        $this->court = Court::factory()->openDaily(8, 23)->create(['base_price' => 100000]);
        $this->tomorrow = CarbonImmutable::parse('2026-12-10');
    }

    private function service(): BookingService
    {
        return app(BookingService::class);
    }

    public function test_booking_holds_slots_and_computes_prices_for_platform_source(): void
    {
        $booking = $this->service()->create($this->court, $this->tomorrow, [19, 20], 'Budi', '6281234567890', BookingSource::Platform);

        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);
        $this->assertSame(19, $booking->start_hour);
        $this->assertSame(21, $booking->end_hour);
        $this->assertSame(200000, $booking->court_price);
        $this->assertSame(3000, $booking->service_fee);
        $this->assertSame(203000, $booking->total);
        $this->assertSame(10000, $booking->commission);
        $this->assertSame(2, $booking->slots()->count());
        $this->assertEquals(now()->addMinutes(15), $booking->expires_at);
    }

    public function test_venue_link_source_has_no_commission(): void
    {
        $booking = $this->service()->create($this->court, $this->tomorrow, [10], 'Budi', '6281234567890', BookingSource::VenueLink);

        $this->assertSame(0, $booking->commission);
        $this->assertSame(3000, $booking->service_fee);
    }

    public function test_same_slot_cannot_be_booked_twice(): void
    {
        $this->service()->create($this->court, $this->tomorrow, [19, 20], 'Budi', '6281234567890', BookingSource::Platform);

        try {
            $this->service()->create($this->court, $this->tomorrow, [20, 21], 'Andi', '6281111111111', BookingSource::Platform);
            $this->fail('Booking kedua seharusnya ditolak.');
        } catch (SlotUnavailableException $e) {
            $this->assertStringContainsString('baru saja diambil', $e->getMessage());
        }

        // Booking yang gagal tidak meninggalkan sisa apa pun.
        $this->assertSame(1, Booking::count());
        $this->assertDatabaseMissing('booking_slots', ['start_hour' => 21]);
    }

    public function test_unique_key_rejects_duplicate_slot_even_without_service_checks(): void
    {
        $booking = $this->service()->create($this->court, $this->tomorrow, [19], 'Budi', '6281234567890', BookingSource::Platform);

        $this->expectException(UniqueConstraintViolationException::class);
        $booking->slots()->create(['court_id' => $this->court->id, 'date' => '2026-12-10', 'start_hour' => 19, 'price' => 1]);
    }

    public function test_expired_hold_releases_slots(): void
    {
        $booking = $this->service()->create($this->court, $this->tomorrow, [19], 'Budi', '6281234567890', BookingSource::Platform);

        $this->travel(16)->minutes();
        $this->artisan('bookings:release-expired')->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());

        // Slotnya bisa dibooking lagi.
        $again = $this->service()->create($this->court, $this->tomorrow, [19], 'Andi', '6281111111111', BookingSource::Platform);
        $this->assertSame(BookingStatus::AwaitingPayment, $again->status);
    }

    public function test_rejects_invalid_selections(): void
    {
        $cases = [
            'tidak berurutan' => [$this->tomorrow, [10, 12]],
            'lebih dari 4 jam' => [$this->tomorrow, [10, 11, 12, 13, 14]],
            'di luar jam buka' => [$this->tomorrow, [23]],
            'jam sudah lewat' => [CarbonImmutable::parse('2026-12-09'), [9]],
            'lebih dari 14 hari' => [CarbonImmutable::parse('2026-12-23'), [10]],
        ];

        foreach ($cases as $label => [$date, $hours]) {
            try {
                $this->service()->create($this->court, $date, $hours, 'Budi', '6281234567890', BookingSource::Platform);
                $this->fail("Seharusnya ditolak: $label");
            } catch (SlotUnavailableException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Booking::count());
    }

    public function test_player_books_through_slot_picker(): void
    {
        $venue = $this->court->venue;

        Livewire::test(SlotPicker::class, ['venue' => $venue])
            ->call('selectDate', '2026-12-10')
            ->call('pickHour', 19)
            ->call('pickHour', 20)
            ->assertSet('picked', [19, 20])
            ->call('openCheckout')
            ->assertSee('Rp203.000')
            ->set('name', 'Budi')
            ->set('phone', '0812-3456-7890')
            ->call('book')
            ->assertRedirect(route('bookings.show', Booking::first()));

        $booking = Booking::first();
        $this->assertSame('6281234567890', $booking->customer_phone);
        $this->assertSame(BookingSource::Platform, $booking->source);

        $this->get(route('bookings.show', $booking))->assertOk()->assertSee('Menunggu pembayaran')->assertSee($booking->code);
    }

    public function test_slot_picker_validates_phone_and_shows_taken_slots(): void
    {
        $venue = $this->court->venue;
        $this->service()->create($this->court, $this->tomorrow, [19], 'Budi', '6281234567890', BookingSource::Platform);

        Livewire::test(SlotPicker::class, ['venue' => $venue])
            ->call('selectDate', '2026-12-10')
            ->assertSee('Booked')
            ->call('pickHour', 19)
            ->assertSet('picked', [])
            ->call('pickHour', 18)
            ->call('openCheckout')
            ->set('name', 'Andi')
            ->set('phone', '12345')
            ->call('book')
            ->assertHasErrors('phone');
    }

    public function test_slot_picker_shows_free_hours_per_court_on_selected_date(): void
    {
        $venue = $this->court->venue;
        $full = Court::factory()->for($venue)->openDaily(8, 10)->create(['name' => 'Lapangan Penuh']);
        $closed = Court::factory()->for($venue)->create(['name' => 'Lapangan Tutup']);
        $this->service()->create($this->court, $this->tomorrow, [19, 20], 'Budi', '6281234567890', BookingSource::Platform);
        $this->service()->create($full, $this->tomorrow, [8, 9], 'Andi', '6281234567891', BookingSource::Platform);

        $picker = Livewire::test(SlotPicker::class, ['venue' => $venue]);

        // Hari ini jam 09:30: slot 8 dan 9 sudah lewat, sisa 10–22.
        $this->assertSame(13, $picker->instance()->availability[$this->court->id]['free']);

        $picker->call('selectDate', '2026-12-10')->assertSee('13 jam kosong')->assertSee('Penuh')->assertSee('Tutup');
        $availability = $picker->instance()->availability;
        $this->assertSame(13, $availability[$this->court->id]['free']);
        $this->assertSame(['open' => true, 'free' => 0, 'promo' => null], $availability[$full->id]);
        $this->assertFalse($availability[$closed->id]['open']);
    }

    public function test_slot_picker_labels_slots_and_shows_week_with_year(): void
    {
        Livewire::test(SlotPicker::class, ['venue' => $this->court->venue])
            ->assertSee('9–15 Desember 2026')
            ->assertSee('16–22 Desember 2026')
            ->call('selectDate', '2026-12-10')
            ->assertSee('Kosong')
            ->assertDontSee('Dipilih')
            ->call('pickHour', 19)
            ->assertSee('Dipilih')
            ->call('pickHour', 19)
            ->assertDontSee('Dipilih');
    }

    public function test_date_range_label_across_month_and_year(): void
    {
        $range = fn (string $a, string $b) => IndoDate::range(CarbonImmutable::parse($a), CarbonImmutable::parse($b));

        $this->assertSame('28 Nov – 4 Des 2026', $range('2026-11-28', '2026-12-04'));
        $this->assertSame('28 Des 2026 – 3 Jan 2027', $range('2026-12-28', '2027-01-03'));
    }

    public function test_slot_picker_uses_venue_link_source_when_referral_cookie_exists(): void
    {
        $venue = $this->court->venue;

        Livewire::withCookie('ss_ref_'.$venue->id, '1')
            ->test(SlotPicker::class, ['venue' => $venue])
            ->assertSet('source', BookingSource::VenueLink->value);
    }

    public function test_player_can_cancel_unpaid_booking(): void
    {
        $booking = $this->service()->create($this->court, $this->tomorrow, [19], 'Budi', '6281234567890', BookingSource::Platform);

        Livewire::test(BookingShow::class, ['booking' => $booking])->call('cancel');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $booking->slots()->count());
    }
}
