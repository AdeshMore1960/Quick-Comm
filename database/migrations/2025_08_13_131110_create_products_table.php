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
       Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->longText('image');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('stock');

            $table->unsignedBigInteger('seller_id')->nullable();
            $table->foreign('seller_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('subcategory_id')->nullable();
            $table->json('specifications')->nullable();
            $table->decimal('rating', 3, 2)->default(0);

            $table->enum('source', ['admin', 'seller'])->default('seller');
            $table->enum('status', ['active', 'inactive'])->default('active');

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
        Schema::dropIfExists('products');
    }
};
