<?php

use App\Http\Controllers\ParkingController;
use Illuminate\Support\Facades\Route;

Route::prefix('lots/{lot}')->group(function () {
    Route::post('vehicles', [ParkingController::class, 'park']);
    Route::delete('vehicles/{plate}', [ParkingController::class, 'unpark']);
    Route::get('availability', [ParkingController::class, 'availability']);
});
