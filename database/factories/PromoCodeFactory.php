<?php

namespace Database\Factories;

use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromoCode>
 */
class PromoCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'KOMUNITAS'.fake()->unique()->numberBetween(10, 99),
            'description' => 'Komunitas futsal',
            'discount_type' => PromoCode::FIXED,
            'discount_value' => 10000,
            'max_discount' => null,
            'quota' => null,
            'per_phone_limit' => 1,
            'starts_on' => today()->subDay(),
            'ends_on' => null,
            'is_active' => true,
        ];
    }
}
