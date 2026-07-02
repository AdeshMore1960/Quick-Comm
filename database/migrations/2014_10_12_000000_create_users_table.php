<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // profile fields
            $table->string('phone')->nullable();
            $table->enum('gender', ['male','female','other'])->nullable();
            $table->date('dob')->nullable();
            $table->string('country')->nullable();
            $table->string('state')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code')->nullable();
            $table->text('address')->nullable();
            $table->string('profile_image')->nullable();

            // roles / admin flags
            $table->string('role')->default('user'); // user or admin
            $table->boolean('is_seller_approved')->default(false);
            $table->timestamp('seller_applied_at')->nullable();
            $table->timestamp('seller_rejected_at')->nullable();
            $table->text('seller_rejection_reason')->nullable();
            $table->boolean('is_main_admin')->default(false);

            // banning
            $table->boolean('is_banned')->default(false);
            $table->timestamp('banned_at')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
