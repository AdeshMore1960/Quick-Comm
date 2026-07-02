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
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // "North", "South", "Metro", etc.
            $table->text('description')->nullable();
            $table->string('postal_codes')->nullable(); // JSON array of postal code ranges or prefixes
            $table->string('states')->nullable(); // JSON array of states
            $table->integer('priority')->default(0); // Lower number = higher priority
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
    }
};
