<?php

namespace App\Data;

use App\Enums\VehicleType;
use App\Http\Requests\ParkVehicleRequest;

final class ParkVehicleData
{
    public function __construct(
        public readonly string $plate,
        public readonly VehicleType $vehicleType,
    ) {}

    public static function fromRequest(ParkVehicleRequest $request): self
    {
        return new self(
            plate: strtoupper(trim($request->validated('plate'))),
            vehicleType: VehicleType::from($request->validated('vehicle_type')),
        );
    }
}
