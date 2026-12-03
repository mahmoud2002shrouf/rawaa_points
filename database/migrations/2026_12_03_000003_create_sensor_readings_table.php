<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sensor_id')->constrained()->cascadeOnDelete();
            $table->integer('distance_mm')->nullable();
            $table->decimal('fill_percentage', 5, 2)->nullable();
            $table->decimal('battery_v', 4, 2)->nullable();
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->integer('rssi')->nullable();
            $table->decimal('snr', 5, 2)->nullable();
            $table->integer('f_cnt')->nullable();
            $table->jsonb('raw_payload');
            $table->jsonb('decoded_payload')->nullable();
            // Microseconds keep two distinct uplinks apart; a redelivery repeats the same value.
            $table->timestamp('received_at', 6)->index();
            $table->timestamps();

            $table->unique(['sensor_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_readings');
    }
};
