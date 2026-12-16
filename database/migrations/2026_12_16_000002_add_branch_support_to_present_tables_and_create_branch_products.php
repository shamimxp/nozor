<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'products',
            'stocks',
            'stock_adjustments',
            'pos_orders',
            'inventory_purchases',
            'collections',
            'return_orders',
            'order_activity_logs',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'branch_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('branch_id')->default(1)->after('id')->index();
                });
            }
        }

        // Track branch_user_id on branch-originated POS orders & inventory purchases
        if (Schema::hasTable('pos_orders') && !Schema::hasColumn('pos_orders', 'branch_user_id')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                $table->unsignedBigInteger('branch_user_id')->nullable()->after('created_by')->index();
            });
        }

        if (Schema::hasTable('inventory_purchases') && !Schema::hasColumn('inventory_purchases', 'branch_user_id')) {
            Schema::table('inventory_purchases', function (Blueprint $table) {
                $table->unsignedBigInteger('branch_user_id')->nullable()->after('created_by')->index();
            });
        }

        // Branch-wise product assignment & stock table
        if (!Schema::hasTable('branch_products')) {
            Schema::create('branch_products', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->decimal('stock', 12, 2)->default(0);
                $table->decimal('selling_price', 12, 2)->nullable();
                $table->decimal('cost_price', 12, 2)->nullable();
                $table->boolean('status')->default(true)->index();
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();

                $table->unique(['branch_id', 'product_id'], 'branch_products_branch_product_unique');
            });
        }

        // Backfill all existing products into Main Branch (branch_id = 1)
        if (Schema::hasTable('products') && Schema::hasTable('branch_products')) {
            $now = now();
            DB::table('products')->orderBy('id')->chunk(200, function ($products) use ($now) {
                $rows = [];
                foreach ($products as $p) {
                    $rows[] = [
                        'branch_id' => 1,
                        'product_id' => $p->id,
                        'stock' => (float) ($p->stock ?? 0),
                        'selling_price' => null,
                        'cost_price' => null,
                        'status' => (bool) ($p->status ?? 1),
                        'assigned_by' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($rows)) {
                    DB::table('branch_products')->insertOrIgnore($rows);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_products');

        if (Schema::hasTable('pos_orders') && Schema::hasColumn('pos_orders', 'branch_user_id')) {
            Schema::table('pos_orders', function (Blueprint $table) {
                $table->dropColumn('branch_user_id');
            });
        }

        if (Schema::hasTable('inventory_purchases') && Schema::hasColumn('inventory_purchases', 'branch_user_id')) {
            Schema::table('inventory_purchases', function (Blueprint $table) {
                $table->dropColumn('branch_user_id');
            });
        }

        $tables = [
            'products',
            'stocks',
            'stock_adjustments',
            'pos_orders',
            'inventory_purchases',
            'collections',
            'return_orders',
            'order_activity_logs',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'branch_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('branch_id');
                });
            }
        }
    }
};
