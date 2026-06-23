<?php

namespace Tests\Feature;

use App\Enums\SpotType;
use App\Models\ParkingLot;
use App\Models\ParkingSection;
use App\Models\ParkingSession;
use App\Models\ParkingSpot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParkingTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Build a lot with named sections. Each section value is an array of
     * SpotType values in position order.
     *
     * Example:
     *   $this->createLot(['A' => [SpotType::Motorcycle, SpotType::Car, SpotType::Car]])
     */
    private function createLot(array $sections): ParkingLot
    {
        $lot = ParkingLot::factory()->create();

        foreach ($sections as $name => $spotTypes) {
            $section = ParkingSection::factory()->create([
                'parking_lot_id' => $lot->id,
                'name' => $name,
            ]);

            foreach ($spotTypes as $position => $type) {
                ParkingSpot::factory()->create([
                    'parking_lot_id' => $lot->id,
                    'parking_section_id' => $section->id,
                    'type' => $type->value,
                    'position' => $position + 1,
                    'current_session_id' => null,
                ]);
            }
        }

        return $lot;
    }

    private function park(ParkingLot $lot, string $plate, string $vehicleType)
    {
        return $this->postJson("/api/lots/{$lot->slug}/vehicles", [
            'plate' => $plate,
            'vehicle_type' => $vehicleType,
        ]);
    }

    private function unpark(ParkingLot $lot, string $plate)
    {
        return $this->deleteJson("/api/lots/{$lot->slug}/vehicles/{$plate}");
    }

    private function availability(ParkingLot $lot)
    {
        return $this->getJson("/api/lots/{$lot->slug}/availability");
    }

    // -------------------------------------------------------------------------
    // Motorcycle tests
    // -------------------------------------------------------------------------

    public function test_motorcycle_parks_in_motorcycle_spot(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Motorcycle, SpotType::Car],
        ]);

        $response = $this->park($lot, 'MOTO-01', 'motorcycle');

        $response->assertStatus(201);
        $response->assertJsonPath('data.vehicle_plate', 'MOTO-01');
        $response->assertJsonPath('data.vehicle_type', 'motorcycle');
        $response->assertJsonCount(1, 'data.spots');
        $response->assertJsonPath('data.spots.0.type', 'motorcycle');
    }

    public function test_motorcycle_falls_back_to_car_spot_when_motorcycle_spots_full(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Motorcycle, SpotType::Car],
        ]);

        // Fill the motorcycle spot
        $this->park($lot, 'MOTO-FIRST', 'motorcycle');

        // Second motorcycle must use the car spot
        $response = $this->park($lot, 'MOTO-02', 'motorcycle');

        $response->assertStatus(201);
        $response->assertJsonPath('data.spots.0.type', 'car');

        // Confirm car spot count dropped
        $availability = $this->availability($lot);
        $availability->assertJsonPath('data.spot_types.car.available', 0);
    }

    // -------------------------------------------------------------------------
    // Car tests
    // -------------------------------------------------------------------------

    public function test_car_parks_in_car_spot(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Car, SpotType::Car],
        ]);

        $response = $this->park($lot, 'CAR-01', 'car');

        $response->assertStatus(201);
        $response->assertJsonPath('data.spots.0.type', 'car');
        $response->assertJsonCount(1, 'data.spots');
    }

    public function test_car_is_rejected_when_only_motorcycle_spots_remain(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Motorcycle, SpotType::Motorcycle],
        ]);

        $response = $this->park($lot, 'CAR-01', 'car');

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    // -------------------------------------------------------------------------
    // Van tests
    // -------------------------------------------------------------------------

    public function test_van_claims_three_consecutive_car_spots(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Car, SpotType::Car, SpotType::Car, SpotType::Car],
        ]);

        $response = $this->park($lot, 'VAN-01', 'van');

        $response->assertStatus(201);
        $response->assertJsonCount(3, 'data.spots');

        // All three spots must be from the same section
        $sections = collect($response->json('data.spots'))->pluck('section')->unique();
        $this->assertCount(1, $sections);

        // Availability drops by 3
        $availability = $this->availability($lot);
        $availability->assertJsonPath('data.spot_types.car.available', 1);
    }

    public function test_van_is_rejected_when_spots_exist_but_none_are_consecutive(): void
    {
        // C1, C3, C5, C7, C9 are free — no 3 consecutive available
        $lot = $this->createLot([
            'A' => array_fill(0, 10, SpotType::Car),
        ]);

        // Occupy every other spot (positions 2, 4, 6, 8, 10)
        $section = $lot->sections()->first();
        $evenSpots = ParkingSpot::where('parking_section_id', $section->id)
            ->whereIn('position', [2, 4, 6, 8, 10])
            ->get();

        foreach ($evenSpots as $spot) {
            $session = ParkingSession::create([
                'parking_lot_id' => $lot->id,
                'vehicle_plate'  => 'FILLER-' . $spot->position,
                'vehicle_type'   => 'car',
                'parked_at'      => now(),
            ]);
            $spot->update(['current_session_id' => $session->id]);
        }

        // Now only odd positions (1,3,5,7,9) are free — no 3 consecutive
        $response = $this->park($lot, 'VAN-01', 'van');

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_van_departure_frees_all_three_spots(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Car, SpotType::Car, SpotType::Car],
        ]);

        $this->park($lot, 'VAN-01', 'van');

        // Confirm all 3 spots occupied
        $this->assertEquals(0, ParkingSpot::where('parking_lot_id', $lot->id)->available()->count());

        $response = $this->unpark($lot, 'VAN-01');

        $response->assertStatus(200);
        $response->assertJsonPath('data.spots_freed', 3);

        // All three spots are now free
        $this->assertEquals(3, ParkingSpot::where('parking_lot_id', $lot->id)->available()->count());
    }

    // -------------------------------------------------------------------------
    // Error / guard tests
    // -------------------------------------------------------------------------

    public function test_parking_same_vehicle_twice_returns_conflict(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Car, SpotType::Car],
        ]);

        $this->park($lot, 'CAR-01', 'car')->assertStatus(201);

        $response = $this->park($lot, 'CAR-01', 'car');
        $response->assertStatus(409);
        $response->assertJsonStructure(['error']);
    }

    public function test_unparking_unknown_vehicle_returns_not_found(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Car],
        ]);

        $response = $this->unpark($lot, 'GHOST-99');

        $response->assertStatus(404);
        $response->assertJsonStructure(['error']);
    }

    // -------------------------------------------------------------------------
    // Availability tests
    // -------------------------------------------------------------------------

    public function test_availability_returns_correct_counts_before_and_after_parking(): void
    {
        $lot = $this->createLot([
            'A' => [SpotType::Motorcycle, SpotType::Car, SpotType::Car, SpotType::Car],
        ]);

        $before = $this->availability($lot);

        $before->assertStatus(200);
        $before->assertJsonPath('data.total_capacity', 4);
        $before->assertJsonPath('data.total_available', 4);
        $before->assertJsonPath('data.spot_types.motorcycle.total', 1);
        $before->assertJsonPath('data.spot_types.motorcycle.available', 1);
        $before->assertJsonPath('data.spot_types.car.total', 3);
        $before->assertJsonPath('data.spot_types.car.available', 3);
        $before->assertJsonPath('data.vehicle_availability.motorcycle', 4); // moto + car
        $before->assertJsonPath('data.vehicle_availability.car', 3);
        $before->assertJsonPath('data.vehicle_availability.van', 1); // floor(3/3)

        // Park a van
        $this->park($lot, 'VAN-01', 'van')->assertStatus(201);

        $after = $this->availability($lot);

        $after->assertJsonPath('data.total_available', 1);
        $after->assertJsonPath('data.spot_types.car.available', 0);
        $after->assertJsonPath('data.vehicle_availability.van', 0);
    }

    public function test_multitenant_lots_are_independent(): void
    {
        $lot1 = $this->createLot(['A' => [SpotType::Car]]);
        $lot2 = $this->createLot(['A' => [SpotType::Car]]);

        $this->park($lot1, 'CAR-01', 'car')->assertStatus(201);

        // lot2 should still have availability
        $this->availability($lot2)
            ->assertJsonPath('data.total_available', 1);

        // Same plate in lot2 is independent (no cross-lot conflict)
        $this->park($lot2, 'CAR-01', 'car')->assertStatus(201);
    }
}
