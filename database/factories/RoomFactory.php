<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            // Tipe kamar mengikuti properti yang sama.
            'room_type_id' => fn (array $attrs) => RoomType::factory()->create(['property_id' => $attrs['property_id']])->id,
            'number' => (string) fake()->unique()->numberBetween(100, 999),
            'floor' => 1,
            'status' => RoomStatus::Siap,
        ];
    }
}
