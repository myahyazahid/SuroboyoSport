<?php

namespace Database\Seeders;

use App\Enums\Sport;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/**
 * Venue contoh (fiktif) untuk development lokal.
 */
class DemoVenueSeeder extends Seeder
{
    public function run(): void
    {
        $venues = [
            ['Arena Futsal Gubeng', 'Gubeng', Sport::Futsal, ['Lapangan A' => 'Vinyl', 'Lapangan B' => 'Rumput sintetis'], 100000],
            ['GOR Badminton Sukolilo', 'Sukolilo', Sport::Badminton, ['Court 1' => 'Karpet', 'Court 2' => 'Karpet', 'Court 3' => 'Karpet'], 45000],
            ['Mulyorejo Mini Soccer', 'Mulyorejo', Sport::MiniSoccer, ['Lapangan Utama' => 'Rumput sintetis'], 350000],
            ['Padel Club Rungkut', 'Rungkut', Sport::Padel, ['Court Biru' => 'Rumput sintetis', 'Court Hijau' => 'Rumput sintetis'], 250000],
        ];

        foreach ($venues as [$name, $district, $sport, $courts, $base]) {
            $venue = Venue::create([
                'slug' => Venue::uniqueSlug($name),
                'name' => $name,
                'address' => 'Jl. Contoh '.$district.' No. '.rand(1, 99).', Surabaya',
                'district' => $district,
                'whatsapp' => '081200000000',
                'facilities' => ['Parkir', 'Musala', 'Kantin'],
                'description' => 'Venue contoh untuk development. Data ini fiktif.',
                'bank_name' => 'BCA',
                'bank_account_number' => '0000000000',
                'bank_account_name' => 'Pemilik '.$name,
            ]);

            $sort = 0;
            foreach ($courts as $courtName => $surface) {
                /** @var Court $court */
                $court = Court::factory()->for($venue)->openDaily(8, 23)->create([
                    'name' => $courtName,
                    'sport' => $sport,
                    'surface' => $surface,
                    'base_price' => $base,
                    'sort' => $sort++,
                ]);

                $court->priceRules()->createMany([
                    ['label' => 'Off-peak', 'days' => [1, 2, 3, 4, 5], 'start_hour' => 8, 'end_hour' => 16, 'price' => (int) round($base * 0.8, -3)],
                    ['label' => 'Peak', 'days' => [1, 2, 3, 4, 5], 'start_hour' => 16, 'end_hour' => 23, 'price' => (int) round($base * 1.2, -3)],
                    ['label' => 'Akhir pekan', 'days' => [6, 7], 'start_hour' => 8, 'end_hour' => 23, 'price' => (int) round($base * 1.3, -3)],
                ]);
            }
        }

        // Promo jam sepi contoh di venue pertama: hari kerja siang, diskon 20%.
        Venue::orderBy('id')->first()?->promos()->create([
            'name' => 'Main siang hemat',
            'days' => [1, 2, 3, 4, 5],
            'start_hour' => 10,
            'end_hour' => 16,
            'discount_percent' => 20,
            'starts_on' => today(),
        ]);

        // Akun staf contoh dihubungkan ke venue pertama.
        User::where('email', 'mitra@suroboyosport.test')->update(['venue_id' => Venue::orderBy('id')->value('id')]);
    }
}
