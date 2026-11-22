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
        Schema::create('recharges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->constrained()->cascadeOnDelete();
            $table->timestamp('recharged_at');
            $table->decimal('amount_kwh', 10, 2);
            $table->decimal('credit_after_kwh', 10, 2);
            $table->string('source', 20)->default('user');
            $table->timestamps();

            $table->index(['meter_id', 'recharged_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recharges');
    }
};
