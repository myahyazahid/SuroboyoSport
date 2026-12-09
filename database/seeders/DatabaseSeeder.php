<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * `php artisan db:seed` (pakai --force di produksi). Tanpa cek APP_ENV, jalan sama di local, staging, produksi.
     * Semua isinya idempoten: aman dijalankan berulang, data yang sudah ada tidak diduplikasi dan password
     * yang sudah diganti tidak ditimpa.
     */
    public function run(): void
    {
        // Venue dulu, supaya akun vendor & staf contoh bisa langsung dihubungkan ke venue pertama.
        $this->call(DemoVenueSeeder::class);
        $this->call(AccountSeeder::class);

        $this->demoAccount('admin@suroboyosport.test', 'Admin Suroboyo Sport', UserRole::Admin);
        $this->demoAccount('mitra@suroboyosport.test', 'Staf Venue Contoh', UserRole::Partner, Venue::orderBy('id')->value('id'));
    }

    private function demoAccount(string $email, string $name, UserRole $role, ?int $venueId = null): void
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        if ($venueId && $user->venue_id === null) {
            $user->update(['venue_id' => $venueId]);
        }
    }
}
