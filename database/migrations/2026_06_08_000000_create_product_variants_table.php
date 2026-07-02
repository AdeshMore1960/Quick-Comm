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
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('sku')->unique();
            $table->json('attributes'); // { "size": "L", "color": "Red", ... }
            $table->decimal('price', 10, 2)->nullable(); // override base product price
            $table->integer('stock')->default(0);
            $table->string('image')->nullable(); // variant-specific image URL
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes for efficient queries
            $table->index('product_id');
            $table->index('sku');
            $table->index(['product_id', 'is_active']);
        });

        // Constraint: quantity across all variants cannot exceed original product stock
        // This is enforced in application logic via ProductVariant model
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
