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
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('flight_number', 12)->index();
            $table->dateTime('departure_time')->index();
            $table->enum('status', ['PENDING','CONFIRMED','CANCELLED','CHECKED_IN'])->index();
            $table->timestamps();
            $table->index(['status','departure_time']); // filtro combinado
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
