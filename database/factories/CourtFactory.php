<?php

namespace Database\Factories;

use App\Enums\Sport;
use App\Models\Court;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Court>
 */
class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'name' => 'Lapangan '.fake()->randomLetter(),
            'sport' => Sport::Futsal,
            'surface' => 'Vinyl',
            'is_indoor' => true,
            'base_price' => 100000,
            'is_active' => true,
        ];
    }

    /** Buka setiap hari dari jam $open sampai $close. */
    public function openDaily(int $open = 8, int $close = 23): static
    {
        return $this->afterCreating(function (Court $court) use ($open, $close): void {
            foreach (range(1, 7) as $day) {
                $court->operatingHours()->create(['day_of_week' => $day, 'open_hour' => $open, 'close_hour' => $close]);
            }
        });
    }
}
