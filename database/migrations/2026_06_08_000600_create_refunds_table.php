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
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Refund amounts
            $table->decimal('amount', 10, 2); // Full refund amount including shipping
            $table->decimal('product_amount', 10, 2); // Product refund
            $table->decimal('shipping_refund', 10, 2)->default(0);
            $table->decimal('tax_refund', 10, 2)->default(0);

            // Status
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->string('gateway_reference')->nullable(); // Payment gateway refund ID
            $table->text('reason')->nullable();

            // Gateway info
            $table->string('payment_method')->nullable(); // original payment method

            $table->timestamp('initiated_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['return_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
