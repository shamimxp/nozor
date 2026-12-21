<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hr_loans')) {
            Schema::create('hr_loans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->string('loan_no', 40)->unique();
                $table->decimal('loan_amount', 15, 2);
                $table->unsignedSmallInteger('total_months');
                $table->decimal('monthly_installment', 15, 2);
                $table->unsignedSmallInteger('start_year');
                $table->unsignedTinyInteger('start_month');
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('remaining_amount', 15, 2)->default(0);
                $table->unsignedSmallInteger('paid_months')->default(0);
                $table->enum('status', ['pending', 'active', 'completed'])->default('pending')->index();
                $table->unsignedBigInteger('activated_by')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->index(['employee_id', 'status'], 'hr_loans_emp_status_idx');
                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('hr_loan_installments')) {
            Schema::create('hr_loan_installments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('loan_id')->constrained('hr_loans')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->unsignedSmallInteger('installment_no');
                $table->unsignedSmallInteger('year')->index();
                $table->unsignedTinyInteger('month')->index();
                $table->decimal('amount', 15, 2);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->enum('status', ['unpaid', 'paid'])->default('unpaid')->index();
                $table->enum('payment_source', ['salary_adjustment', 'manual'])->nullable();
                $table->foreignId('payroll_id')->nullable()->constrained('hr_payrolls')->nullOnDelete();
                $table->date('payment_date')->nullable();
                $table->string('payment_method', 50)->nullable();
                $table->string('reference_no', 100)->nullable();
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('paid_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->unique(['loan_id', 'year', 'month'], 'hr_loan_inst_loan_ym_unique');
                $table->index(['employee_id', 'year', 'month', 'status'], 'hr_loan_inst_emp_ym_status_idx');
                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        Schema::table('hr_payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('hr_payrolls', 'loan_deduction')) {
                $table->decimal('loan_deduction', 15, 2)->default(0)->after('deduction_overridden');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hr_payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('hr_payrolls', 'loan_deduction')) {
                $table->dropColumn('loan_deduction');
            }
        });

        Schema::dropIfExists('hr_loan_installments');
        Schema::dropIfExists('hr_loans');
    }
};
