<?php

namespace Database\Factories;

use App\Enums\SpotType;
use App\Models\ParkingLot;
use App\Models\ParkingSection;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParkingSpotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'parking_lot_id' => ParkingLot::factory(),
            'parking_section_id' => ParkingSection::factory(),
            'type' => $this->faker->randomElement(SpotType::cases())->value,
            'position' => $this->faker->unique()->numberBetween(1, 100),
            'current_session_id' => null,
        ];
    }
}
