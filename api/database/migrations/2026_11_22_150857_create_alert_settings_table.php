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
        Schema::create('alert_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('info_pct')->default(50);
            $table->unsignedTinyInteger('warning_pct')->default(25);
            $table->unsignedTinyInteger('urgent_pct')->default(10);
            $table->unsignedTinyInteger('critical_pct')->default(5);
            $table->time('daily_reminder_time')->default('08:00');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alert_settings');
    }
};
