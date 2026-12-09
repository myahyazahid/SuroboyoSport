<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VenueTest extends TestCase
{
    use RefreshDatabase;

    public function test_venue_list_and_detail_show_active_venues_only(): void
    {
        $active = Venue::factory()->create(['name' => 'Arena Aktif']);
        Court::factory()->for($active)->openDaily()->create(['name' => 'Lapangan Utama']);
        Venue::factory()->create(['name' => 'Arena Tutup', 'is_active' => false]);

        $this->get('/venue')->assertOk()->assertSee('Arena Aktif')->assertDontSee('Arena Tutup');
        $this->get('/venue/'.$active->slug)->assertOk()->assertSee('Lapangan Utama');
    }

    public function test_slug_is_unique(): void
    {
        $a = Venue::factory()->create(['name' => 'Arena Sama']);
        $b = Venue::factory()->create(['name' => 'Arena Sama']);

        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_referral_link_sets_cookie_and_redirects(): void
    {
        $venue = Venue::factory()->create();

        $this->get('/v/'.$venue->slug)
            ->assertRedirect(route('venues.show', $venue))
            ->assertCookie('ss_ref_'.$venue->id);
    }

    public function test_price_rule_narrowest_match_wins_and_falls_back_to_base_price(): void
    {
        $court = Court::factory()->openDaily(8, 23)->create(['base_price' => 80000]);
        $court->priceRules()->create(['days' => range(1, 7), 'start_hour' => 16, 'end_hour' => 23, 'price' => 120000]);
        $court->priceRules()->create(['days' => [6, 7], 'start_hour' => 18, 'end_hour' => 23, 'price' => 150000]);

        $monday = CarbonImmutable::parse('next monday');
        $saturday = CarbonImmutable::parse('next saturday');

        $this->assertSame(80000, $court->priceAt($monday, 10));
        $this->assertSame(120000, $court->priceAt($monday, 19));
        $this->assertSame(150000, $court->priceAt($saturday, 19));
        $this->assertSame(range(8, 22), $court->slotHoursOn($monday));
    }

    public function test_partner_only_sees_courts_of_own_venue(): void
    {
        $mine = Venue::factory()->create();
        $other = Venue::factory()->create();
        Court::factory()->for($mine)->create(['name' => 'Punyaku']);
        Court::factory()->for($other)->create(['name' => 'Punya Orang']);
        $partner = User::factory()->partner()->create(['venue_id' => $mine->id]);

        $this->actingAs($partner)->get('/mitra/courts')
            ->assertOk()->assertSee('Punyaku')->assertDontSee('Punya Orang');
    }

    public function test_admin_can_open_venue_resource(): void
    {
        Venue::factory()->create(['name' => 'Arena Admin']);

        $this->actingAs(User::factory()->admin()->create())->get('/admin/venues')
            ->assertOk()->assertSee('Arena Admin');
    }

    public function test_pilot_import_is_idempotent(): void
    {
        $dir = sys_get_temp_dir().'/pilot-test';
        @mkdir($dir);
        file_put_contents("$dir/venue.csv", file_get_contents(base_path('docs/pilot/venue.csv')));
        $csv = preg_replace('/^V01,CONTOH /m', 'V01,', file_get_contents("$dir/venue.csv"));
        file_put_contents("$dir/venue.csv", $csv);
        copy(base_path('docs/pilot/lapangan.csv'), "$dir/lapangan.csv");
        copy(base_path('docs/pilot/harga.csv'), "$dir/harga.csv");

        $this->artisan('pilot:import', ['dir' => $dir])->assertSuccessful();
        $this->artisan('pilot:import', ['dir' => $dir])->assertSuccessful();

        $this->assertSame(1, Venue::count());
        $this->assertGreaterThan(0, Court::count());
        $this->assertSame(1, User::where('venue_id', Venue::first()->id)->count());
    }
}
