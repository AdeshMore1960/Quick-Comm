<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * This migration adds comprehensive indexes for performance optimization.
     */
    public function up(): void
    {
        $this->addIndexIfMissing('orders', 'user_id');
        $this->addIndexIfMissing('orders', 'status');
        $this->addIndexIfMissing('orders', ['status', 'created_at']);
        $this->addIndexIfMissing('orders', ['user_id', 'created_at']);
        $this->addIndexIfMissing('orders', ['payment_status', 'status']);
        $this->addIndexIfMissing('orders', 'created_at');

        $this->addIndexIfMissing('order_items', 'seller_id');
        $this->addIndexIfMissing('order_items', ['seller_id', 'created_at']);
        $this->addIndexIfMissing('order_items', 'order_id');

        $this->addIndexIfMissing('products', 'seller_id');
        $this->addIndexIfMissing('products', 'category_id');
        $this->addIndexIfMissing('products', 'subcategory_id');
        $this->addIndexIfMissing('products', 'status');
        $this->addIndexIfMissing('products', ['status', 'stock']);
        $this->addIndexIfMissing('products', ['category_id', 'status']);
        $this->addIndexIfMissing('products', ['seller_id', 'status']);

        $this->addIndexIfMissing('users', 'email');
        $this->addIndexIfMissing('users', 'role');
        $this->addIndexIfMissing('users', ['role', 'created_at']);

        $this->addIndexIfMissing('cart_items', 'user_id');
        $this->addIndexIfMissing('cart_items', 'product_id');
        $this->addIndexIfMissing('cart_items', ['user_id', 'product_id']);

        $this->addIndexIfMissing('reviews', 'product_id');
        $this->addIndexIfMissing('reviews', 'user_id');
        $this->addIndexIfMissing('reviews', ['product_id', 'created_at']);

        $this->addIndexIfMissing('ads', 'product_id');
        $this->addIndexIfMissing('ads', 'is_active');
        $this->addIndexIfMissing('ads', ['is_active', 'priority']);
        $this->addIndexIfMissing('ads', ['is_active', 'created_at']);

        $this->addIndexIfMissing('seller_profiles', 'user_id');

        $this->addIndexIfMissing('categories', 'is_active');
        $this->addIndexIfMissing('subcategories', 'category_id');
        $this->addIndexIfMissing('subcategories', 'is_active');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropIndexIfExists('orders', 'user_id');
        $this->dropIndexIfExists('orders', 'status');
        $this->dropIndexIfExists('orders', ['status', 'created_at']);
        $this->dropIndexIfExists('orders', ['user_id', 'created_at']);
        $this->dropIndexIfExists('orders', ['payment_status', 'status']);
        $this->dropIndexIfExists('orders', 'created_at');

        $this->dropIndexIfExists('products', 'seller_id');
        $this->dropIndexIfExists('products', 'category_id');
        $this->dropIndexIfExists('products', 'subcategory_id');
        $this->dropIndexIfExists('products', 'status');
        $this->dropIndexIfExists('products', ['status', 'stock']);
        $this->dropIndexIfExists('products', ['category_id', 'status']);
        $this->dropIndexIfExists('products', ['seller_id', 'status']);

        $this->dropIndexIfExists('users', 'email');
        $this->dropIndexIfExists('users', 'role');
        $this->dropIndexIfExists('users', ['role', 'created_at']);

        $this->dropIndexIfExists('order_items', 'seller_id');
        $this->dropIndexIfExists('order_items', ['seller_id', 'created_at']);
        $this->dropIndexIfExists('order_items', 'order_id');

        $this->dropIndexIfExists('cart_items', 'user_id');
        $this->dropIndexIfExists('cart_items', 'product_id');
        $this->dropIndexIfExists('cart_items', ['user_id', 'product_id']);

        $this->dropIndexIfExists('reviews', 'product_id');
        $this->dropIndexIfExists('reviews', 'user_id');
        $this->dropIndexIfExists('reviews', ['product_id', 'created_at']);

        $this->dropIndexIfExists('ads', 'product_id');
        $this->dropIndexIfExists('ads', 'is_active');
        $this->dropIndexIfExists('ads', ['is_active', 'priority']);
        $this->dropIndexIfExists('ads', ['is_active', 'created_at']);

        $this->dropIndexIfExists('seller_profiles', 'user_id');

        $this->dropIndexIfExists('categories', 'is_active');
        $this->dropIndexIfExists('subcategories', 'category_id');
        $this->dropIndexIfExists('subcategories', 'is_active');
    }

    private function addIndexIfMissing(string $table, array|string $columns, ?string $indexName = null): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        $name = $indexName ?? $this->buildIndexName($table, $columns);
        if ($this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
            $blueprint->index($columns, $name);
        });
    }

    private function dropIndexIfExists(string $table, array|string $columns, ?string $indexName = null): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        $name = $indexName ?? $this->buildIndexName($table, $columns);
        if (!$this->indexExists($table, $name)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($name) {
            $blueprint->dropIndex($name);
        });
    }

    private function buildIndexName(string $table, array|string $columns): string
    {
        $parts = is_array($columns) ? $columns : [$columns];
        return $table . '_' . implode('_', $parts) . '_index';
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $result = DB::select("PRAGMA index_list('" . $table . "')");
            foreach ($result as $row) {
                if ((string) ($row->name ?? '') === $indexName) {
                    return true;
                }
            }
            return false;
        }

        if ($driver === 'pgsql') {
            $result = DB::select(
                'SELECT indexname FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ? AND indexname = ?',
                [$table, $indexName]
            );
            return !empty($result);
        }

        $result = DB::select('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ?', [$indexName]);
        return !empty($result);
    }
};
