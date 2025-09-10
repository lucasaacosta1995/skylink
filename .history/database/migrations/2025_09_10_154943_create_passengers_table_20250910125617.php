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
        Schema::create('passengers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('reservation_id')->index();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('document_number')->nullable()->index();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->foreign('reservation_id')->references('id')->on('reservations')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('passengers');
    }
};
