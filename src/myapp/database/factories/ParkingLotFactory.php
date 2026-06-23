<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ParkingLotFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->words(3, true) . ' Parking';
        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . $this->faker->unique()->randomNumber(4),
        ];
    }
}
