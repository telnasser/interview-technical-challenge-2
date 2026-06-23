<?php

namespace App\Models;

use App\Enums\VehicleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingSession extends Model
{
    protected $fillable = [
        'parking_lot_id',
        'vehicle_plate',
        'vehicle_type',
        'parked_at',
        'departed_at',
    ];

    protected $casts = [
        'vehicle_type' => VehicleType::class,
        'parked_at' => 'datetime',
        'departed_at' => 'datetime',
    ];

    public function lot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class, 'parking_lot_id');
    }

    public function spots(): HasMany
    {
        return $this->hasMany(ParkingSpot::class, 'current_session_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('departed_at');
    }
}
