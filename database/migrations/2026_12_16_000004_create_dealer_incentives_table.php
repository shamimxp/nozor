<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dealer_incentives')) {
            Schema::create('dealer_incentives', function (Blueprint $table) {
                $table->id();
                $table->string('incentive_no', 40)->unique();
                $table->unsignedBigInteger('dealer_id')->index();
                $table->unsignedSmallInteger('incentive_year')->index();

                // Yearly Net Product Value Calculation Snapshot
                $table->unsignedInteger('eligible_orders_count')->default(0);
                $table->decimal('gross_product_amount', 15, 2)->default(0);
                $table->decimal('carrying_charge_excluded', 15, 2)->default(0);
                $table->decimal('returns_deducted', 15, 2)->default(0);
                $table->decimal('base_buy_amount', 15, 2)->default(0);

                // Incentive Rule & Result
                $table->enum('incentive_type', ['fixed', 'percentage']);
                $table->decimal('incentive_value', 15, 2);
                $table->decimal('calculated_amount', 15, 2);

                // Two-step Workflow: pending -> credited (or cancelled while pending)
                $table->enum('status', ['pending', 'credited', 'cancelled'])->default('pending')->index();
                $table->unsignedBigInteger('dealer_wallet_transaction_id')->nullable()->index();
                $table->json('settled_orders_snapshot')->nullable();

                $table->text('note')->nullable();
                $table->text('cancel_reason')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('credited_by')->nullable();
                $table->timestamp('credited_at')->nullable();
                $table->unsignedBigInteger('cancelled_by')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['dealer_id', 'incentive_year', 'status'], 'dealer_incentives_dealer_year_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dealer_incentives');
    }
};
