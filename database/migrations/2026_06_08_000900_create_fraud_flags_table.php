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
        Schema::create('fraud_flags', function (Blueprint $table) {
            $table->id();

            // Entity being flagged
            $table->string('entity_type'); // Order, User, Payment, etc.
            $table->unsignedBigInteger('entity_id');

            // Fraud details
            $table->string('rule_name'); // e.g., "duplicate_payment", "unusual_location"
            $table->enum('risk_level', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->text('reason');
            $table->text('evidence')->nullable(); // JSON with supporting data

            // Action taken
            $table->enum('status', ['flagged', 'under_review', 'verified_safe', 'verified_fraud'])->default('flagged');
            $table->text('admin_notes')->nullable();

            // Auto-actions
            $table->enum('action', ['none', 'hold', 'block', 'require_verification'])->default('none');

            // Resolution
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');

            $table->timestamps();

            // Indexes
            $table->index(['entity_type', 'entity_id']);
            $table->index(['status', 'created_at']);
            $table->index(['risk_level', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fraud_flags');
    }
};
