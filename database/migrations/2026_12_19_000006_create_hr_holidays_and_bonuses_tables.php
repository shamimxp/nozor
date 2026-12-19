<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hr_holidays')) {
            Schema::create('hr_holidays', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('title');
                $table->date('start_date')->index();
                $table->date('end_date')->index();
                $table->unsignedSmallInteger('total_days')->default(1);
                $table->text('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('hr_bonuses')) {
            Schema::create('hr_bonuses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->default(1)->index();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->unsignedSmallInteger('year')->index();
                $table->unsignedTinyInteger('month')->index();
                $table->string('title');
                $table->enum('amount_type', ['fixed', 'percentage'])->default('fixed');
                $table->decimal('rate', 15, 2)->default(0);
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('note', 500)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedBigInteger('deleted_by')->nullable();
                $table->string('deletion_batch_id', 64)->nullable();

                $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            });
        }

        Schema::table('hr_payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('hr_payrolls', 'unpaid_leave_days')) {
                $table->unsignedTinyInteger('unpaid_leave_days')->default(0)->after('leave_days');
            }
            if (!Schema::hasColumn('hr_payrolls', 'holiday_days')) {
                $table->unsignedTinyInteger('holiday_days')->default(0)->after('unpaid_leave_days');
            }
            if (!Schema::hasColumn('hr_payrolls', 'deduction_overridden')) {
                $table->boolean('deduction_overridden')->default(false)->after('deduction_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hr_payrolls', function (Blueprint $table) {
            foreach (['deduction_overridden', 'holiday_days', 'unpaid_leave_days'] as $col) {
                if (Schema::hasColumn('hr_payrolls', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('hr_bonuses');
        Schema::dropIfExists('hr_holidays');
    }
};
