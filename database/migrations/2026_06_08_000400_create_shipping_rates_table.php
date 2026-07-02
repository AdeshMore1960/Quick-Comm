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
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained('shipping_zones')->onDelete('cascade');

            // Rate calculation method
            $table->enum('rate_type', ['flat', 'weight_based', 'value_based', 'tiered']);

            // Flat rate
            $table->decimal('flat_rate', 10, 2)->nullable();

            // Weight-based: rate per kg
            $table->decimal('weight_rate', 10, 2)->nullable(); // Per kg
            $table->decimal('base_weight_fee', 10, 2)->nullable(); // Base fee

            // Value-based: percentage of order value
            $table->decimal('value_percentage', 10, 2)->nullable();
            $table->decimal('min_value_fee', 10, 2)->nullable(); // Minimum fee
            $table->decimal('max_value_fee', 10, 2)->nullable(); // Maximum fee

            // Free shipping threshold
            $table->decimal('free_shipping_above', 10, 2)->nullable();

            // Delivery time
            $table->integer('min_delivery_days')->default(1);
            $table->integer('max_delivery_days')->default(7);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index('zone_id');
            $table->index(['zone_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};
