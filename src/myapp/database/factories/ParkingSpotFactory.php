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
            'parking_section_id' => ParkingSection::factory(),
            'parking_lot_id' => fn (array $attrs) => ParkingSection::find($attrs['parking_section_id'])->parking_lot_id,
            'type' => $this->faker->randomElement(SpotType::cases())->value,
            'position' => $this->faker->unique()->numberBetween(1, 100),
            'current_session_id' => null,
        ];
    }
}
