<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Enforce at the DB level that the same plate cannot have two active
        // sessions in the same lot (departed_at IS NULL = active).
        DB::statement('
            CREATE UNIQUE INDEX parking_sessions_active_plate_unique
            ON parking_sessions (parking_lot_id, vehicle_plate)
            WHERE departed_at IS NULL
        ');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS parking_sessions_active_plate_unique');
    }
};
