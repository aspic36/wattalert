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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meter_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('cycle_id')->default(0);
            $table->string('threshold', 20);
            $table->string('kind', 20)->default('alert');
            $table->string('title');
            $table->text('body');
            $table->timestamp('sent_at')->nullable();
            $table->string('fcm_status', 20)->default('pending');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['meter_id', 'cycle_id', 'threshold', 'kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
