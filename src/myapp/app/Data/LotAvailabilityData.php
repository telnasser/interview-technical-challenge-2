<?php

namespace App\Data;

final readonly class LotAvailabilityData
{
    public function __construct(
        public int $totalSpots,
        public int $availableSpots,
        public int $totalMotorcycleSpots,
        public int $availableMotorcycleSpots,
        public int $totalCarSpots,
        public int $availableCarSpots,
        public int $availableForMotorcycle,
        public int $availableForCar,
        public int $availableForVan,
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
