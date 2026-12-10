<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aktifkan mode WAL & optimasi PRAGMA untuk SQLite agar baca/tulis super cepat
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA journal_mode = WAL;');
            DB::statement('PRAGMA synchronous = NORMAL;');
            DB::statement('PRAGMA cache_size = -64000;');
            DB::statement('PRAGMA temp_store = MEMORY;');
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->index(['sold_at', 'deleted_at'], 'idx_sales_sold_deleted');
            $table->index(['client_id', 'sold_at'], 'idx_sales_client_sold');
            $table->index(['user_id', 'sold_at'], 'idx_sales_user_sold');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->index(['sale_id', 'product_id'], 'idx_sale_items_sale_prod');
            $table->index('product_id', 'idx_sale_items_prod');
        });

        Schema::table('wastes', function (Blueprint $table) {
            $table->index(['wasted_at', 'deleted_at'], 'idx_wastes_date_deleted');
            $table->index('product_id', 'idx_wastes_prod');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'name'], 'idx_products_active_name');
            $table->index('category_id', 'idx_products_category');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->index(['is_active', 'name'], 'idx_clients_active_name');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_sold_deleted');
            $table->dropIndex('idx_sales_client_sold');
            $table->dropIndex('idx_sales_user_sold');
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_sale_prod');
            $table->dropIndex('idx_sale_items_prod');
        });
        Schema::table('wastes', function (Blueprint $table) {
            $table->dropIndex('idx_wastes_date_deleted');
            $table->dropIndex('idx_wastes_prod');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_active_name');
            $table->dropIndex('idx_products_category');
        });
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('idx_clients_active_name');
        });
    }
};
