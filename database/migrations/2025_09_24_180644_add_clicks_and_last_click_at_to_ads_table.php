<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            // Add a clicks counter and a timestamp of the last click
            $table->unsignedBigInteger('clicks')->default(0)->after('meta');
            $table->timestamp('last_click_at')->nullable()->after('clicks');

            // optional index for faster sorting/filtering by clicks
            $table->index('clicks');
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropIndex(['clicks']);
            $table->dropColumn(['clicks', 'last_click_at']);
        });
    }
};
