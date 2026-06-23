<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parking_spots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parking_lot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parking_section_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // 'motorcycle' or 'car'
            $table->unsignedInteger('position'); // sequential within section
            $table->foreignId('current_session_id')
                ->nullable()
                ->constrained('parking_sessions')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['parking_section_id', 'position']);
            $table->index(['parking_lot_id', 'type', 'current_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parking_spots');
    }
};
