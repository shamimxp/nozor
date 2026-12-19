<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hr_employees')) {
            Schema::create('hr_employees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->string('employee_code', 40)->unique();
                $table->string('name');
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('designation')->nullable();
                $table->string('department')->nullable();
                $table->date('joining_date')->nullable();
                $table->decimal('monthly_salary', 15, 2)->default(0);
                $table->string('nid_number', 50)->nullable();
                $table->text('address')->nullable();
                $table->string('bank_name')->nullable();
                $table->string('bank_account_no', 100)->nullable();
                $table->string('photo')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->unsignedBigInteger('admin_id')->nullable()->index();
                $table->unsignedBigInteger('branch_user_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('hr_leave_types')) {
            Schema::create('hr_leave_types', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name');
                $table->unsignedSmallInteger('annual_quota')->nullable();
                $table->boolean('is_paid')->default(true);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('hr_leaves')) {
            Schema::create('hr_leaves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->foreignId('leave_type_id')->constrained('hr_leave_types')->restrictOnDelete();
                $table->date('start_date')->index();
                $table->date('end_date')->index();
                $table->unsignedSmallInteger('total_days')->default(1);
                $table->text('reason')->nullable();
                $table->string('attachment')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('admin_note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('hr_attendances')) {
            Schema::create('hr_attendances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->date('attendance_date')->index();
                $table->enum('status', ['present', 'absent', 'late', 'leave'])->default('present')->index();
                $table->time('check_in')->nullable();
                $table->time('check_out')->nullable();
                $table->foreignId('leave_id')->nullable()->constrained('hr_leaves')->nullOnDelete();
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('marked_by')->nullable();
                $table->timestamps();

                $table->unique(['employee_id', 'attendance_date'], 'hr_attendances_emp_date_unique');
                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('hr_payrolls')) {
            Schema::create('hr_payrolls', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->unsignedSmallInteger('year')->index();
                $table->unsignedTinyInteger('month')->index();
                $table->string('payslip_no', 40)->unique();
                $table->decimal('base_salary', 15, 2)->default(0);
                $table->unsignedTinyInteger('present_days')->default(0);
                $table->unsignedTinyInteger('late_days')->default(0);
                $table->unsignedTinyInteger('absent_days')->default(0);
                $table->unsignedTinyInteger('leave_days')->default(0);
                $table->decimal('bonus_amount', 15, 2)->default(0);
                $table->decimal('deduction_amount', 15, 2)->default(0);
                $table->string('deduction_note', 500)->nullable();
                $table->decimal('net_salary', 15, 2)->default(0);
                $table->decimal('paid_amount', 15, 2)->default(0);
                $table->decimal('due_amount', 15, 2)->default(0);
                $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid')->index();
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->unique(['employee_id', 'year', 'month'], 'hr_payrolls_emp_year_month_unique');
                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('hr_payroll_payments')) {
            Schema::create('hr_payroll_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('payroll_id')->constrained('hr_payrolls')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->decimal('amount', 15, 2);
                $table->date('payment_date')->index();
                $table->enum('payment_type', ['advance', 'installment', 'final_settlement'])->default('installment');
                $table->string('payment_method', 50)->default('Cash');
                $table->string('reference_no', 100)->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('paid_by')->nullable();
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
        Schema::dropIfExists('hr_payroll_payments');
        Schema::dropIfExists('hr_payrolls');
        Schema::dropIfExists('hr_attendances');
        Schema::dropIfExists('hr_leaves');
        Schema::dropIfExists('hr_leave_types');
        Schema::dropIfExists('hr_employees');
    }
};
