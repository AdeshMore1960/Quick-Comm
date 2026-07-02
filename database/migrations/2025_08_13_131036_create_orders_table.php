<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name'); // or billing_name
            $table->json('items');
            $table->decimal('total_amount', 10, 2);
            $table->unsignedBigInteger('coupon_id')->nullable()->index();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->unsignedBigInteger('shipping_zone_id')->nullable()->index();
            $table->decimal('shipping_fee', 10, 2)->default(0);
            $table->string('invoice_id')->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('status')->default('pending');
            $table->string('seller_approval_status')->default('pending');
            $table->string('tracking_number')->nullable();
            $table->string('courier_name')->nullable();
            $table->dateTime('estimated_delivery')->nullable();
            $table->dateTime('seller_approved_at')->nullable();
            $table->dateTime('processing_at')->nullable();
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('out_for_delivery_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->string('gateway_order_id')->nullable()->unique();
            $table->string('shipping_address')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('orders');
    }
};
