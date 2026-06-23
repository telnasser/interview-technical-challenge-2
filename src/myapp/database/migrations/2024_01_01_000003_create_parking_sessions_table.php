<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parking_lot_id')->constrained()->cascadeOnDelete();
            $table->string('vehicle_plate');
            $table->string('vehicle_type');
            $table->timestamp('parked_at');
            $table->timestamp('departed_at')->nullable();
            $table->timestamps();

            $table->index(['parking_lot_id', 'vehicle_plate', 'departed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_sessions');
    }
};
