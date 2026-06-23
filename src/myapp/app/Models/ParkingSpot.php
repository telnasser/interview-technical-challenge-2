<?php

namespace App\Models;

use App\Enums\SpotType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParkingSpot extends Model
{
    use HasFactory;

    protected $fillable = [
        'parking_lot_id',
        'parking_section_id',
        'type',
        'position',
        'current_session_id',
    ];

    protected $casts = [
        'type' => SpotType::class,
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(ParkingSection::class, 'parking_section_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class, 'parking_lot_id');
    }

    public function currentSession(): BelongsTo
    {
        return $this->belongsTo(ParkingSession::class, 'current_session_id');
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('current_session_id');
    }

    public function isAvailable(): bool
    {
        return $this->current_session_id === null;
    }
}
