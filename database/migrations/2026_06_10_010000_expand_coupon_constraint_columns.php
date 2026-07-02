<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE coupons MODIFY applicable_categories TEXT NULL');
            DB::statement('ALTER TABLE coupons MODIFY applicable_sellers TEXT NULL');
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE coupons ALTER COLUMN applicable_categories TYPE TEXT');
            DB::statement('ALTER TABLE coupons ALTER COLUMN applicable_sellers TYPE TEXT');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE coupons MODIFY applicable_categories VARCHAR(255) NULL');
            DB::statement('ALTER TABLE coupons MODIFY applicable_sellers VARCHAR(255) NULL');
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE coupons ALTER COLUMN applicable_categories TYPE VARCHAR(255)');
            DB::statement('ALTER TABLE coupons ALTER COLUMN applicable_sellers TYPE VARCHAR(255)');
        }
    }
};
