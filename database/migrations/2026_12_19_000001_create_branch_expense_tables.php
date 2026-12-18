<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('expense_types')) {
            Schema::create('expense_types', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name');
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('branch_user_id')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->unique(['branch_id', 'name'], 'expense_types_branch_name_unique');
                $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('expense_deposits')) {
            Schema::create('expense_deposits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->index();
                $table->decimal('amount', 15, 2);
                $table->date('date')->index();
                $table->enum('payment_method', ['cash', 'bank', 'cheque', 'mobile_banking'])->default('cash');
                $table->text('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('branch_user_id')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->index();
                $table->foreignId('expense_type_id')->constrained('expense_types')->restrictOnDelete();
                $table->date('date')->index();
                $table->decimal('amount', 15, 2);
                $table->enum('payment_type', ['cash', 'bank', 'cheque', 'mobile_banking'])->default('cash');

                // Dynamic payment details
                $table->string('bank_name')->nullable();
                $table->string('bank_branch')->nullable();
                $table->string('cheque_number')->nullable();
                $table->string('account_number')->nullable();
                $table->string('transaction_number')->nullable();
                $table->string('account_holder')->nullable();
                $table->string('account_type')->nullable(); // Bkash, Nagad, Rocket, etc.

                $table->text('description')->nullable();
                $table->string('attachment')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('branch_user_id')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_deposits');
        Schema::dropIfExists('expense_types');
    }
};
