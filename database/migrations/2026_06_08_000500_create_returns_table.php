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
        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Return details
            $table->enum('status', ['pending', 'approved', 'rejected', 'shipped_back', 'completed'])->default('pending');
            $table->text('reason');
            $table->text('description')->nullable();
            $table->json('items'); // Products being returned

            // Approval workflow
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Return shipping
            $table->string('return_tracking_number')->nullable();
            $table->string('return_courier')->nullable();
            $table->timestamp('shipped_back_at')->nullable();
            $table->timestamp('received_back_at')->nullable();

            // Completion
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['order_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('returns');
    }
};
