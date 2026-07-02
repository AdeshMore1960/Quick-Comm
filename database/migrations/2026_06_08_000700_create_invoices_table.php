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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Invoice details
            $table->string('invoice_number')->unique(); // e.g., INV-2026-001234
            $table->enum('type', ['sale', 'credit_note', 'debit_note'])->default('sale');

            // Amounts
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('shipping_fee', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);

            // Status
            $table->enum('status', ['draft', 'issued', 'sent', 'viewed', 'paid', 'cancelled'])->default('draft');

            // Dates
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Storage
            $table->string('file_path')->nullable(); // Path to generated PDF
            $table->string('file_name')->nullable(); // e.g., "INV-2026-001234.pdf"

            // Additional info
            $table->text('notes')->nullable();
            $table->text('terms')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('invoice_number');
            $table->index(['order_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'invoice_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
