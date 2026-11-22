<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('simulation_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('profile', 20)->default('medium');
            $table->boolean('evening_peak')->default(true);
            $table->unsignedTinyInteger('noise_pct')->default(10);
            $table->unsignedInteger('speed_factor')->default(1);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('seed')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('simulation_profiles');
    }
};
