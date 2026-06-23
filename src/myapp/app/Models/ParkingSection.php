<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingSection extends Model
{
    use HasFactory;

    protected $fillable = ['parking_lot_id', 'name'];

    public function lot(): BelongsTo
    {
        return $this->belongsTo(ParkingLot::class, 'parking_lot_id');
    }

    public function spots(): HasMany
    {
        return $this->hasMany(ParkingSpot::class);
    }
}
