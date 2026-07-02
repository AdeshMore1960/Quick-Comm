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
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('source'); // razorpay, stripe, etc
            $table->string('external_event_id')->unique(); // Event ID from payment gateway
            $table->string('event_type'); // payment.authorized, refund.created, etc
            $table->json('payload'); // Full webhook payload
            $table->text('signature')->nullable(); // For verification

            // Status and retry tracking
            $table->enum('status', ['received', 'processing', 'processed', 'failed', 'invalid_signature', 'error'])->default('received');
            $table->integer('retry_count')->default(0);
            $table->text('error_message')->nullable();
            $table->text('last_error')->nullable();

            // Metadata
            $table->string('ip_address')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['source', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('external_event_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
