<?php

namespace App\Http\Controllers;

use App\Data\ParkVehicleData;
use App\Http\Requests\ParkVehicleRequest;
use App\Models\ParkingLot;
use App\Services\ParkingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParkingController extends Controller
{
    public function __construct(private readonly ParkingService $service) {}

    public function park(ParkVehicleRequest $request, ParkingLot $lot): JsonResponse
    {
        $session = $this->service->park($lot, ParkVehicleData::fromRequest($request));

        return response()->json([
            'data' => [
                'session_id'    => $session->id,
                'vehicle_plate' => $session->vehicle_plate,
                'vehicle_type'  => $session->vehicle_type->value,
                'parked_at'     => $session->parked_at->toIso8601String(),
                'spots'         => $session->spots->map(fn ($spot) => [
                    'id'       => $spot->id,
                    'section'  => $spot->section->name,
                    'position' => $spot->position,
                    'type'     => $spot->type->value,
                ]),
            ],
        ], 201);
    }

    public function unpark(Request $request, ParkingLot $lot, string $plate): JsonResponse
    {
        ['session' => $session, 'freed' => $freed] = $this->service->unpark($lot, $plate);

        return response()->json([
            'data' => [
                'session_id'    => $session->id,
                'vehicle_plate' => $session->vehicle_plate,
                'vehicle_type'  => $session->vehicle_type->value,
                'parked_at'     => $session->parked_at->toIso8601String(),
                'departed_at'   => $session->departed_at->toIso8601String(),
                'spots_freed'   => $freed,
            ],
        ]);
    }

    public function availability(ParkingLot $lot): JsonResponse
    {
        return response()->json([
            'data' => $this->service->availability($lot)->toArray(),
        ]);
    }
}
