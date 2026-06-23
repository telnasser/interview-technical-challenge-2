<?php

namespace App\Data;

use App\Enums\VehicleType;
use App\Http\Requests\ParkVehicleRequest;

final readonly class ParkVehicleData
{
    public function __construct(
        public string $plate,
        public VehicleType $vehicleType,
    ) {}

    public static function fromRequest(ParkVehicleRequest $request): self
    {
        return new self(
            plate: strtoupper($request->validated('plate')),
            vehicleType: VehicleType::from($request->validated('vehicle_type')),
        );
    }
}
