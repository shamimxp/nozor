<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            if (!Schema::hasColumn('collections', 'delivered_due_after')) {
                $table->decimal('delivered_due_after', 12, 2)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('collections', 'total_due_after')) {
                $table->decimal('total_due_after', 12, 2)->nullable()->after('delivered_due_after');
            }
            if (!Schema::hasColumn('collections', 'wallet_balance_after')) {
                $table->decimal('wallet_balance_after', 12, 2)->nullable()->after('total_due_after');
            }
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $cols = array_filter(
                ['delivered_due_after', 'total_due_after', 'wallet_balance_after'],
                fn ($col) => Schema::hasColumn('collections', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
