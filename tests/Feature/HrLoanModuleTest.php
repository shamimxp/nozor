<?php

namespace Tests\Feature;

use App\Models\Admin\Admin;
use App\Models\Branch;
use App\Models\HrEmployee;
use App\Models\HrLoan;
use App\Models\HrPayroll;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HrLoanModuleTest extends TestCase
{
    use DatabaseTransactions;

    private Admin $admin;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::firstOrFail();
        $this->branch = Branch::firstOrFail();
    }

    private function createEmployee(float $salary = 20000): HrEmployee
    {
        return HrEmployee::create([
            'branch_id'      => $this->branch->id,
            'employee_code'  => HrEmployee::generateEmployeeCode(),
            'name'           => 'Test Loan Employee',
            'monthly_salary' => $salary,
            'status'         => 'active',
            'created_by'     => $this->admin->id,
        ]);
    }

    private function createPayroll(HrEmployee $emp, int $year, int $month): HrPayroll
    {
        return HrPayroll::create([
            'branch_id'        => $emp->branch_id,
            'employee_id'      => $emp->id,
            'year'             => $year,
            'month'            => $month,
            'payslip_no'       => HrPayroll::generatePayslipNo($year, $month),
            'base_salary'      => $emp->monthly_salary,
            'bonus_amount'     => 0,
            'deduction_amount' => 0,
            'loan_deduction'   => 0,
            'net_salary'       => $emp->monthly_salary,
            'paid_amount'      => 0,
            'due_amount'       => $emp->monthly_salary,
            'status'           => 'unpaid',
            'created_by'       => $this->admin->id,
        ]);
    }

    public function test_pending_loan_lifecycle_rounding_edit_lock_and_delete_rules(): void
    {
        $emp = $this->createEmployee(25000);

        // 1. Create loan -> starts as pending with exact rounding schedule
        $res = $this->actingAs($this->admin, 'admin')->postJson(route('admin.hr.loans.store'), [
            'employee_id'  => $emp->id,
            'loan_amount'  => 10000,
            'total_months' => 3,
            'start_year'   => 2027,
            'start_month'  => 1,
            'note'         => 'Emergency loan',
        ]);

        $res->assertOk()->assertJson(['success' => true]);
        $loan = HrLoan::with('installments')->findOrFail($res->json('data.id'));

        $this->assertEquals('pending', $loan->status);
        $this->assertCount(3, $loan->installments);
        $this->assertEquals(3333.33, (float) $loan->installments[0]->amount);
        $this->assertEquals(3333.33, (float) $loan->installments[1]->amount);
        $this->assertEquals(3333.34, (float) $loan->installments[2]->amount);
        $this->assertEquals(10000.00, round((float) $loan->installments->sum('amount'), 2));

        // 2. Pending loan is ignored by salary loan adjustment
        $payrollJan = $this->createPayroll($emp, 2027, 1);
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.payroll.adjust-loan', $payrollJan->id))
            ->assertStatus(422);

        // 3. Edit allowed while pending
        $this->actingAs($this->admin, 'admin')->putJson(route('admin.hr.loans.update', $loan->id), [
            'employee_id'  => $emp->id,
            'loan_amount'  => 6000,
            'total_months' => 3,
            'start_year'   => 2027,
            'start_month'  => 1,
            'note'         => 'Updated pending loan',
        ])->assertOk();

        $loan->refresh();
        $this->assertEquals(6000.00, (float) $loan->loan_amount);
        $this->assertEquals(2000.00, (float) $loan->monthly_installment);

        // 4. Activate loan -> edit must now be blocked
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.loans.activate', $loan->id))
            ->assertOk();

        $loan->refresh();
        $this->assertEquals('active', $loan->status);

        $this->actingAs($this->admin, 'admin')->putJson(route('admin.hr.loans.update', $loan->id), [
            'employee_id'  => $emp->id,
            'loan_amount'  => 9000,
            'total_months' => 3,
            'start_year'   => 2027,
            'start_month'  => 1,
        ])->assertStatus(422);

        // 5. Active loan with 0 paid installments can be deleted
        $this->actingAs($this->admin, 'admin')
            ->deleteJson(route('admin.hr.loans.destroy', $loan->id))
            ->assertOk();
        $this->assertSoftDeleted('hr_loans', ['id' => $loan->id]);
    }

    public function test_salary_adjustment_manual_payment_skip_and_auto_completion(): void
    {
        $emp = $this->createEmployee(20000);

        // Create 2-month active loan: Jan 2027 & Feb 2027 (3000 each)
        $res = $this->actingAs($this->admin, 'admin')->postJson(route('admin.hr.loans.store'), [
            'employee_id'  => $emp->id,
            'loan_amount'  => 6000,
            'total_months' => 2,
            'start_year'   => 2027,
            'start_month'  => 1,
        ])->assertOk();

        $loan = HrLoan::with('installments')->findOrFail($res->json('data.id'));
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.loans.activate', $loan->id))
            ->assertOk();

        // Month 1 (Jan 2027): Adjust via One-Click Salary Adjustment
        $payrollJan = $this->createPayroll($emp, 2027, 1);
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.payroll.adjust-loan', $payrollJan->id))
            ->assertOk()
            ->assertJson(['success' => true]);

        $payrollJan->refresh();
        $this->assertEquals(3000.00, (float) $payrollJan->loan_deduction);
        $this->assertEquals(17000.00, (float) $payrollJan->net_salary);
        $this->assertEquals(17000.00, (float) $payrollJan->due_amount);

        // Trying to adjust Jan 2027 again must be blocked (no double deduction)
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.payroll.adjust-loan', $payrollJan->id))
            ->assertStatus(422);

        // Deleting active loan after paid installment must be blocked
        $this->actingAs($this->admin, 'admin')
            ->deleteJson(route('admin.hr.loans.destroy', $loan->id))
            ->assertStatus(422);

        // Payroll payment history must clearly include loan deduction breakdown
        $histRes = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.hr.payroll.payments', $payrollJan->id))
            ->assertOk();
        $this->assertEquals('3,000.00', $histRes->json('loan_deduction'));
        $this->assertCount(1, $histRes->json('loan_deductions'));
        $this->assertEquals($loan->loan_no, $histRes->json('loan_deductions.0.loan_no'));

        // Month 2 (Feb 2027): Pay manually from Loan section
        $febInst = $loan->installments()->where('year', 2027)->where('month', 2)->firstOrFail();
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.loans.pay-installment', $loan->id), [
                'installment_id' => $febInst->id,
                'payment_date'   => '2027-02-10',
                'payment_method' => 'Cash',
                'reference_no'   => 'CASH-001',
                'note'           => 'Paid directly in cash',
            ])
            ->assertOk()
            ->assertJson(['status' => 'completed']);

        $loan->refresh();
        $this->assertEquals('completed', $loan->status);
        $this->assertEquals(6000.00, (float) $loan->paid_amount);
        $this->assertEquals(0.00, (float) $loan->remaining_amount);

        // Month 2 salary adjustment must SKIP because Feb 2027 was already paid manually
        $payrollFeb = $this->createPayroll($emp, 2027, 2);
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.hr.payroll.adjust-loan', $payrollFeb->id))
            ->assertStatus(422);

        $payrollFeb->refresh();
        $this->assertEquals(0.00, (float) $payrollFeb->loan_deduction);
        $this->assertEquals(20000.00, (float) $payrollFeb->net_salary);

        // Loan history endpoint shows both Salary Adjustment and Manual Payment clearly
        $loanHist = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.hr.loans.history', $loan->id))
            ->assertOk();
        $this->assertEquals('Salary Adjustment', $loanHist->json('installments.0.source'));
        $this->assertEquals('Manual Payment', $loanHist->json('installments.1.source'));

        // Verify DataTables AJAX responses for both Loans and Payroll contain zero escaped HTML tags
        $payrollDt = $this->actingAs($this->admin, 'admin')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('admin.hr.payroll.index', ['year' => 2027, 'month' => 1]))
            ->assertOk();
        $payrollBody = $payrollDt->getContent();
        $this->assertStringNotContainsString('&lt;span', $payrollBody);
        $this->assertStringNotContainsString('&lt;div', $payrollBody);
        $this->assertStringNotContainsString('&lt;strong', $payrollBody);
        $this->assertStringNotContainsString('&lt;button', $payrollBody);

        $loansDt = $this->actingAs($this->admin, 'admin')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('admin.hr.loans.index'))
            ->assertOk();
        $loansBody = $loansDt->getContent();
        $this->assertStringNotContainsString('&lt;span', $loansBody);
        $this->assertStringNotContainsString('&lt;div', $loansBody);
        $this->assertStringNotContainsString('&lt;strong', $loansBody);
        $this->assertStringNotContainsString('&lt;button', $loansBody);
    }
}
