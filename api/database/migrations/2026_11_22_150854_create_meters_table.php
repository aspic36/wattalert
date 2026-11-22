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
        Schema::create('meters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('meter_number', 20)->unique();
            $table->string('label', 100);
            $table->string('usage_type', 30)->default('domicile');
            $table->boolean('is_simulated')->default(true);
            $table->decimal('reference_credit_kwh', 10, 2)->default(0);
            $table->string('alert_state', 20)->default('comfortable');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meters');
    }
};
