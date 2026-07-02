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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Actor information
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('user_email')->nullable(); // Store email in case user is deleted
            $table->string('user_role')->nullable(); // Snapshot of role at time of action
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();

            // Action details
            $table->string('action'); // e.g., order.created, payment.processed, user.updated
            $table->string('entity_type'); // e.g., Order, Payment, User
            $table->unsignedBigInteger('entity_id')->nullable(); // ID of affected entity
            $table->enum('status', ['success', 'failed', 'warning'])->default('success');

            // Changes
            $table->json('old_values')->nullable(); // Previous state
            $table->json('new_values')->nullable(); // New state
            $table->text('description')->nullable(); // Human-readable summary

            // Error tracking
            $table->text('error_message')->nullable();

            // Metadata
            $table->json('metadata')->nullable(); // Additional context

            $table->timestamps();

            // Indexes for efficient querying
            $table->index(['user_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
