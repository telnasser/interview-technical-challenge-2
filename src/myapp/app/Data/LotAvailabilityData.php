<?php

namespace App\Data;

final class LotAvailabilityData
{
    public function __construct(
        public readonly int $totalSpots,
        public readonly int $availableSpots,
        public readonly int $totalMotorcycleSpots,
        public readonly int $availableMotorcycleSpots,
        public readonly int $totalCarSpots,
        public readonly int $availableCarSpots,
        public readonly int $availableForMotorcycle,
        public readonly int $availableForCar,
        public readonly int $availableForVan,
    ) {}

    public function toArray(): array
    {
        return [
            'total_capacity' => $this->totalSpots,
            'total_available' => $this->availableSpots,
            'spot_types' => [
                'motorcycle' => [
                    'total' => $this->totalMotorcycleSpots,
                    'available' => $this->availableMotorcycleSpots,
                ],
                'car' => [
                    'total' => $this->totalCarSpots,
                    'available' => $this->availableCarSpots,
                ],
            ],
            'vehicle_availability' => [
                'motorcycle' => $this->availableForMotorcycle,
                'car' => $this->availableForCar,
                'van' => $this->availableForVan,
            ],
        ];
    }
}
