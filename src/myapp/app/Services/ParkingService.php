<?php

namespace App\Services;

use App\Data\LotAvailabilityData;
use App\Data\ParkVehicleData;
use App\Enums\SpotType;
use App\Enums\VehicleType;
use App\Exceptions\NoAvailabilityException;
use App\Exceptions\VehicleAlreadyParkedException;
use App\Exceptions\VehicleNotParkedException;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Models\ParkingLot;
use App\Models\ParkingSession;
use App\Models\ParkingSpot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ParkingService
{
    public function park(ParkingLot $lot, ParkVehicleData $data): ParkingSession
    {
        return DB::transaction(function () use ($lot, $data) {
            $this->assertNotAlreadyParked($lot, $data->plate);

            $spots = match ($data->vehicleType) {
                VehicleType::Motorcycle => $this->findMotorcycleSpot($lot),
                VehicleType::Car        => $this->findCarSpot($lot),
                VehicleType::Van        => $this->findVanSpots($lot),
            };

            try {
                $session = ParkingSession::create([
                    'parking_lot_id' => $lot->id,
                    'vehicle_plate'  => $data->plate,
                    'vehicle_type'   => $data->vehicleType,
                    'parked_at'      => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // Two concurrent requests for the same plate both passed the
                // non-locking exists() check; the DB unique index caught the
                // loser — surface it as the documented 409.
                throw new VehicleAlreadyParkedException($data->plate);
            }

            ParkingSpot::whereIn('id', $spots->pluck('id'))
                ->update(['current_session_id' => $session->id]);

            return $session->load('spots.section');
        });
    }

    public function unpark(ParkingLot $lot, string $plate): array
    {
        return DB::transaction(function () use ($lot, $plate) {
            $session = ParkingSession::query()
                ->where('parking_lot_id', $lot->id)
                ->where('vehicle_plate', strtoupper(trim($plate)))
                ->active()
                ->lockForUpdate()
                ->first();

            if (! $session) {
                throw new VehicleNotParkedException($plate);
            }

            $freed = ParkingSpot::where('current_session_id', $session->id)
                ->update(['current_session_id' => null]);

            $session->update(['departed_at' => now()]);

            return ['session' => $session->fresh(), 'freed' => $freed];
        });
    }

    public function availability(ParkingLot $lot): LotAvailabilityData
    {
        $spots = ParkingSpot::query()
            ->where('parking_lot_id', $lot->id)
            ->get(['type', 'current_session_id', 'parking_section_id', 'position']);

        $totalMoto = $spots->where('type', SpotType::Motorcycle)->count();
        $totalCar  = $spots->where('type', SpotType::Car)->count();
        $availMoto = $spots->where('type', SpotType::Motorcycle)->whereNull('current_session_id')->count();
        $availCar  = $spots->where('type', SpotType::Car)->whereNull('current_session_id')->count();

        return new LotAvailabilityData(
            totalSpots: $totalMoto + $totalCar,
            availableSpots: $availMoto + $availCar,
            totalMotorcycleSpots: $totalMoto,
            availableMotorcycleSpots: $availMoto,
            totalCarSpots: $totalCar,
            availableCarSpots: $availCar,
            availableForMotorcycle: $availMoto + $availCar,
            availableForCar: $availCar,
            availableForVan: $this->countAvailableVanSlots(
                $spots->where('type', SpotType::Car)->whereNull('current_session_id')
            ),
        );
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function assertNotAlreadyParked(ParkingLot $lot, string $plate): void
    {
        $exists = ParkingSession::query()
            ->where('parking_lot_id', $lot->id)
            ->where('vehicle_plate', strtoupper(trim($plate)))
            ->active()
            ->exists();

        if ($exists) {
            throw new VehicleAlreadyParkedException($plate);
        }
    }

    private function findMotorcycleSpot(ParkingLot $lot): Collection
    {
        $spot = ParkingSpot::query()
            ->where('parking_lot_id', $lot->id)
            ->available()
            ->whereIn('type', [SpotType::Motorcycle->value, SpotType::Car->value])
            ->orderByRaw("CASE WHEN type = ? THEN 0 ELSE 1 END", [SpotType::Motorcycle->value])
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (! $spot) {
            throw new NoAvailabilityException('No available spot for motorcycle.');
        }

        return collect([$spot]);
    }

    private function findCarSpot(ParkingLot $lot): Collection
    {
        $spot = ParkingSpot::query()
            ->where('parking_lot_id', $lot->id)
            ->where('type', SpotType::Car->value)
            ->available()
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (! $spot) {
            throw new NoAvailabilityException('No available car spot.');
        }

        return collect([$spot]);
    }

    private function findVanSpots(ParkingLot $lot): Collection
    {
        $availableCarSpots = ParkingSpot::query()
            ->where('parking_lot_id', $lot->id)
            ->where('type', SpotType::Car->value)
            ->available()
            ->orderBy('parking_section_id')
            ->orderBy('position')
            ->lockForUpdate()
            ->get();

        $consecutive = $this->findConsecutiveSpots($availableCarSpots, 3);

        if (! $consecutive) {
            throw new NoAvailabilityException('No three consecutive car spots available for van.');
        }

        return $consecutive;
    }

    private function findConsecutiveSpots(Collection $spots, int $count): ?Collection
    {
        $grouped = $spots->groupBy('parking_section_id');

        foreach ($grouped as $sectionSpots) {
            $sorted = $sectionSpots->sortBy('position')->values();

            for ($i = 0; $i <= $sorted->count() - $count; $i++) {
                $candidate = $sorted->slice($i, $count)->values();

                $isConsecutive = true;
                for ($j = 1; $j < $count; $j++) {
                    if ($candidate[$j]->position !== $candidate[$j - 1]->position + 1) {
                        $isConsecutive = false;
                        break;
                    }
                }

                if ($isConsecutive) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function countAvailableVanSlots(Collection $availableCarSpots): int
    {
        $grouped = $availableCarSpots->groupBy('parking_section_id');
        $total = 0;

        foreach ($grouped as $sectionSpots) {
            $sorted = $sectionSpots->sortBy('position')->values();
            $runLength = 1;

            for ($i = 1; $i < $sorted->count(); $i++) {
                if ($sorted[$i]->position === $sorted[$i - 1]->position + 1) {
                    $runLength++;
                } else {
                    $total += intdiv($runLength, 3);
                    $runLength = 1;
                }
            }

            $total += intdiv($runLength, 3);
        }

        return $total;
    }
}
