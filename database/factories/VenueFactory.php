<?php

namespace Database\Factories;

use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Venue>
 */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Arena '.fake()->unique()->lastName(),
            'address' => fake()->streetAddress(),
            'district' => fake()->randomElement(['Gubeng', 'Sukolilo', 'Mulyorejo', 'Rungkut', 'Tambaksari']),
            'whatsapp' => '0812'.fake()->numerify('########'),
            'facilities' => ['Parkir', 'Musala'],
            'is_active' => true,
        ];
    }
}
