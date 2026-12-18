<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_purchase_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_purchase_payments', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('inventory_purchase_id')->index();
            }
            if (!Schema::hasColumn('inventory_purchase_payments', 'branch_user_id')) {
                $table->unsignedBigInteger('branch_user_id')->nullable()->after('created_by')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_purchase_payments', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_purchase_payments', 'branch_user_id')) {
                $table->dropColumn('branch_user_id');
            }
            if (Schema::hasColumn('inventory_purchase_payments', 'branch_id')) {
                $table->dropColumn('branch_id');
            }
        });
    }
};
