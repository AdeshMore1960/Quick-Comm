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
        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('order_id')->nullable()->constrained('orders')->onDelete('set null');

            $table->decimal('discount_amount', 10, 2); // Actual discount applied
            $table->enum('status', ['applied', 'reversed'])->default('applied');

            $table->string('reason')->nullable(); // Reason if reversed (e.g., order returned)

            $table->timestamps();

            // Indexes
            $table->index(['coupon_id', 'user_id']);
            $table->index(['user_id', 'created_at']);
            $table->unique(['coupon_id', 'order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupon_redemptions');
    }
};
