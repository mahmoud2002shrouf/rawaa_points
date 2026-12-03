<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('dev_eui', 16)->unique();
            $table->string('model')->default('DDS75-LB2');
            $table->integer('tank_height_mm')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->integer('last_distance_mm')->nullable();
            $table->decimal('last_battery_v', 4, 2)->nullable();
            $table->integer('last_rssi')->nullable();
            $table->decimal('last_snr', 5, 2)->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensors');
    }
};
