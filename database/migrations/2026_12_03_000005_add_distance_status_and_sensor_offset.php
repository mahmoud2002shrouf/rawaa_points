<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sensors', function (Blueprint $table) {
            $table->integer('sensor_offset_mm')->default(0);
            $table->string('last_distance_status', 20)->nullable();
        });

        // Readings stored before this column existed keep a null status.
        Schema::table('sensor_readings', function (Blueprint $table) {
            $table->string('distance_status', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sensors', function (Blueprint $table) {
            $table->dropColumn(['sensor_offset_mm', 'last_distance_status']);
        });

        Schema::table('sensor_readings', function (Blueprint $table) {
            $table->dropColumn('distance_status');
        });
    }
};
