<?php

// database/migrations/2025_09_18_000000_create_ads_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['product','banner'])->default('product');
            $table->unsignedBigInteger('product_id')->nullable()->index(); // for product ads
            $table->string('title')->nullable();
            $table->string('tagline')->nullable();
            $table->text('image')->nullable();         // banner image or small image
            $table->string('target_url')->nullable();  // where banner clicks go
            $table->decimal('bid', 10, 2)->default(0); // sorting / bidding priority
            $table->decimal('price', 10, 2)->nullable(); // amount paid (optional)
            $table->decimal('offer_price', 10, 2)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(false); // enabled after payment/admin activation
            $table->unsignedInteger('priority')->default(0); // manual priority override
            $table->json('meta')->nullable(); // extra data (e.g. placement)
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamp('last_click_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->index(['starts_at','ends_at','is_active']);
            $table->index('clicks');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads');
    }
};

