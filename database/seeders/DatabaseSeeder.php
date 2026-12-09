<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun contoh untuk development lokal. Jangan dipakai di server produksi.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin Suroboyo Sport',
            'email' => 'admin@suroboyosport.test',
        ]);

        User::factory()->partner()->create([
            'name' => 'Staf Venue Contoh',
            'email' => 'mitra@suroboyosport.test',
        ]);

        $this->call(DemoVenueSeeder::class);
    }
}
