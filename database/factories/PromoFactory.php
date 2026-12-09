<?php

namespace Database\Factories;

use App\Models\Promo;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promo>
 */
class PromoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'name' => 'Promo siang',
            'days' => [1, 2, 3, 4, 5],
            'start_hour' => 10,
            'end_hour' => 15,
            'discount_percent' => 20,
            'court_ids' => null,
            'starts_on' => today()->subDay(),
            'ends_on' => null,
            'is_active' => true,
        ];
    }
}
