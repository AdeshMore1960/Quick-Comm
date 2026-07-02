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
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->string('idempotency_key')->unique(); // Prevent duplicate processing
            $table->enum('method', ['card', 'upi', 'cod']); // Payment method
            $table->string('gateway_reference')->nullable()->unique(); // External gateway ID
            $table->enum('status', ['pending', 'success', 'failed', 'cancelled'])->default('pending');
            $table->decimal('amount', 12, 2); // Amount processed
            $table->text('gateway_response')->nullable(); // Raw response from gateway
            $table->text('error_message')->nullable(); // Error details if failed
            $table->timestamp('attempted_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Indexes for quick lookups
            $table->index('order_id');
            $table->index('idempotency_key');
            $table->index('gateway_reference');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
