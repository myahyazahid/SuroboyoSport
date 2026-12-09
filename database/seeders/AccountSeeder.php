<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/**
 * Akun panel bawaan: admin platform (superadmin) dan admin venue (vendor).
 *
 * Sengaja tanpa cek APP_ENV, jadi bisa dijalankan di local, staging, maupun produksi:
 *   php artisan db:seed --class=AccountSeeder --force
 *
 * Idempoten: aman dijalankan berulang. Password "password" hanya dipasang saat akun pertama
 * kali dibuat; kalau password sudah diganti, menjalankan ulang seeder tidak menimpanya.
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $this->account('superadmin', 'superadmin@suroboyosport.id', [
            'name' => 'Super Admin Suroboyo Sport',
            'role' => UserRole::Admin,
            'venue_id' => null,
        ]);

        $vendor = $this->account('vendor', 'vendor@suroboyosport.id', [
            'name' => 'Admin Venue',
            'role' => UserRole::Partner,
        ]);

        // Hubungkan ke venue pertama kalau belum punya venue. Kalau belum ada venue sama sekali,
        // biarkan kosong; admin bisa memasangkan venue dari panel /admin nanti.
        if ($vendor->venue_id === null && ($venueId = Venue::orderBy('id')->value('id'))) {
            $vendor->update(['venue_id' => $venueId]);
        }

        $this->command?->info('Akun siap: superadmin / password (panel /admin), vendor / password (panel /mitra).');
    }

    /** @param  array<string, mixed>  $attributes */
    private function account(string $username, string $email, array $attributes): User
    {
        $user = User::where('username', $username)->orWhere('email', $email)->first() ?? new User;

        $user->fill([...$attributes, 'username' => $username, 'email' => $email]);
        $user->email_verified_at ??= now();

        if (! $user->exists || $user->password === null) {
            $user->password = 'password';
        }

        $user->save();

        return $user;
    }
}
