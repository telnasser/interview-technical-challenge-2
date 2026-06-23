<?php

namespace Database\Seeders;

use App\Enums\SpotType;
use App\Models\ParkingLot;
use App\Models\ParkingSection;
use App\Models\ParkingSpot;
use Illuminate\Database\Seeder;

class ParkingLotSeeder extends Seeder
{
    public function run(): void
    {
        $lot = ParkingLot::firstOrCreate(
            ['slug' => 'main-street'],
            ['name' => 'Main Street Parking']
        );

        $sections = [
            'A' => ['motorcycle' => 5, 'car' => 10],
            'B' => ['motorcycle' => 5, 'car' => 10],
            'C' => ['motorcycle' => 0, 'car' => 10],
        ];

        foreach ($sections as $sectionName => $spotCounts) {
            $section = ParkingSection::firstOrCreate([
                'parking_lot_id' => $lot->id,
                'name' => $sectionName,
            ]);

            $position = 1;

            for ($i = 0; $i < $spotCounts['motorcycle']; $i++) {
                ParkingSpot::firstOrCreate([
                    'parking_section_id' => $section->id,
                    'position' => $position,
                ], [
                    'parking_lot_id' => $lot->id,
                    'type' => SpotType::Motorcycle->value,
                    'current_session_id' => null,
                ]);
                $position++;
            }

            for ($i = 0; $i < $spotCounts['car']; $i++) {
                ParkingSpot::firstOrCreate([
                    'parking_section_id' => $section->id,
                    'position' => $position,
                ], [
                    'parking_lot_id' => $lot->id,
                    'type' => SpotType::Car->value,
                    'current_session_id' => null,
                ]);
                $position++;
            }
        }
    }
}
