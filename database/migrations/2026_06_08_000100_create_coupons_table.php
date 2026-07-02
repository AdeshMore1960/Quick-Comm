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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // Coupon code (e.g., SUMMER20)
            $table->text('description')->nullable();

            // Discount configuration
            $table->enum('discount_type', ['percentage', 'fixed']); // percentage or fixed amount
            $table->decimal('discount_value', 10, 2); // 20 for 20% or 20 for $20 off
            $table->decimal('max_discount', 10, 2)->nullable(); // Max discount cap for percentage

            // Usage limits
            $table->integer('usage_limit')->nullable(); // Total uses allowed (null = unlimited)
            $table->integer('usage_per_customer')->default(1); // Uses per customer
            $table->integer('used_count')->default(0); // Current usage count

            // Validity
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();

            // Conditions
            $table->decimal('minimum_purchase', 10, 2)->nullable(); // Min order amount
            $table->string('applicable_categories')->nullable(); // JSON: [1, 2, 3]
            $table->string('applicable_sellers')->nullable(); // JSON: [1, 2, 3]
            $table->boolean('for_first_purchase_only')->default(false);

            // Status
            $table->boolean('is_active')->default(true);

            // Admin tracking
            $table->foreignId('created_by')->nullable()->constrained('users');

            $table->timestamps();

            // Indexes
            $table->index('code');
            $table->index('is_active');
            $table->index(['is_active', 'valid_until']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
