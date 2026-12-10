<?php

namespace Database\Factories;

use App\Enums\PropertyType;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'type' => PropertyType::Guesthouse,
            'address' => fake()->address(),
            'checkin_time' => '14:00',
            'checkout_time' => '12:00',
            'tax_percent' => 10,
            'service_percent' => 0,
            'price_includes_tax' => true,
            'discount_limit_percent' => 5,
            'is_active' => true,
        ];
    }
}
