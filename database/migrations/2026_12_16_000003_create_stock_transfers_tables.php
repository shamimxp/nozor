<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_transfers')) {
            Schema::create('stock_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_number', 50)->unique();
                $table->unsignedBigInteger('from_branch_id')->index(); // Supplying branch (approves)
                $table->unsignedBigInteger('to_branch_id')->index();   // Requesting branch (receives)
                $table->enum('status', ['pending', 'approved', 'received', 'cancelled'])->default('pending')->index();

                $table->text('request_note')->nullable();
                $table->text('approve_note')->nullable();
                $table->text('receive_note')->nullable();
                $table->text('cancel_reason')->nullable();

                $table->unsignedBigInteger('requested_by_admin_id')->nullable();
                $table->unsignedBigInteger('requested_by_branch_user_id')->nullable();

                $table->unsignedBigInteger('approved_by_admin_id')->nullable();
                $table->unsignedBigInteger('approved_by_branch_user_id')->nullable();
                $table->timestamp('approved_at')->nullable();

                $table->unsignedBigInteger('received_by_admin_id')->nullable();
                $table->unsignedBigInteger('received_by_branch_user_id')->nullable();
                $table->timestamp('received_at')->nullable();

                $table->unsignedBigInteger('cancelled_by_admin_id')->nullable();
                $table->unsignedBigInteger('cancelled_by_branch_user_id')->nullable();
                $table->timestamp('cancelled_at')->nullable();

                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('stock_transfer_items')) {
            Schema::create('stock_transfer_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('stock_transfer_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->decimal('requested_qty', 12, 2);
                $table->decimal('approved_qty', 12, 2)->nullable();
                $table->decimal('received_qty', 12, 2)->nullable();
                $table->timestamps();

                $table->foreign('stock_transfer_id')
                    ->references('id')
                    ->on('stock_transfers')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
    }
};
