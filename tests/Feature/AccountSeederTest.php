<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Support\Auth\Login;
use App\Models\Court;
use App\Models\Promo;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\AccountSeeder;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_superadmin_dan_vendor(): void
    {
        $venue = Venue::factory()->create();

        $this->seed(AccountSeeder::class);

        $admin = User::where('username', 'superadmin')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('password', $admin->password));

        $vendor = User::where('username', 'vendor')->firstOrFail();
        $this->assertSame(UserRole::Partner, $vendor->role);
        $this->assertSame($venue->id, $vendor->venue_id);
        $this->assertTrue(Hash::check('password', $vendor->password));
    }

    public function test_seeder_idempoten_dan_tidak_menimpa_password_yang_sudah_diganti(): void
    {
        $this->seed(AccountSeeder::class);
        User::where('username', 'superadmin')->firstOrFail()->update(['password' => 'rahasia-baru']);

        $this->seed(AccountSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertTrue(Hash::check('rahasia-baru', User::where('username', 'superadmin')->value('password')));
    }

    public function test_vendor_tanpa_venue_tetap_dibuat(): void
    {
        $this->seed(AccountSeeder::class);

        $this->assertNull(User::where('username', 'vendor')->value('venue_id'));
    }

    public function test_login_panel_bisa_pakai_username_atau_email(): void
    {
        $this->seed(AccountSeeder::class);

        Filament::setCurrentPanel('admin');
        Livewire::test(Login::class)
            ->fillForm(['email' => 'superadmin', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs(User::where('username', 'superadmin')->first());

        auth()->logout();

        Filament::setCurrentPanel('mitra');
        Livewire::test(Login::class)
            ->fillForm(['email' => 'vendor@suroboyosport.id', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs(User::where('username', 'vendor')->first());
    }

    public function test_login_vendor_ditolak_di_panel_admin(): void
    {
        $this->seed(AccountSeeder::class);

        Filament::setCurrentPanel('admin');
        Livewire::test(Login::class)
            ->fillForm(['email' => 'vendor', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_db_seed_biasa_bisa_dijalankan_berulang(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [User::count(), Venue::count(), Court::count(), Promo::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [User::count(), Venue::count(), Court::count(), Promo::count()]);
        $this->assertSame(4, Venue::count());
        $this->assertSame(UserRole::Admin, User::where('username', 'superadmin')->first()->role);
        $this->assertNotNull(User::where('username', 'vendor')->value('venue_id'));
        $this->assertNotNull(User::where('email', 'mitra@suroboyosport.test')->value('venue_id'));
    }
}
