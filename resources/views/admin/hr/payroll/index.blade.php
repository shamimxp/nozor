@extends('layouts.admin')
@section('title', 'Payroll & Payslips')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 6px;">
    <a href="{{ route('admin.hr.loans.index') }}" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center text-nowrap" style="gap: 5px;">
        <i data-feather="credit-card" style="width: 14px; height: 14px; flex-shrink: 0;"></i>
        <span>Loans</span>
    </a>
    <a href="{{ route('admin.hr.bonuses.index') }}" class="btn btn-sm btn-outline-success d-inline-flex align-items-center text-nowrap" style="gap: 5px;">
        <i data-feather="gift" style="width: 14px; height: 14px; flex-shrink: 0;"></i>
        <span>Bonuses</span>
    </a>
    @can('hr.payroll')
    <button type="button" id="adjustAllLoansBtn" class="btn btn-sm btn-warning d-inline-flex align-items-center text-nowrap" style="gap: 5px; display: none !important;">
        <i data-feather="check-square" style="width: 14px; height: 14px; flex-shrink: 0;"></i>
        <span>Adjust Loans (<span id="pendingLoanBadge">0</span>)</span>
    </button>
    <button type="button" id="generatePayrollBtn" class="btn btn-sm btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 5px;">
        <i data-feather="refresh-cw" style="width: 14px; height: 14px; flex-shrink: 0;"></i>
        <span>Generate / Sync</span>
    </button>
    @endcan
</div>
@endsection

@section('content')
<style>
    .payroll-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    #payrollTable {
        width: 100% !important;
        table-layout: auto;
        margin-bottom: 0;
    }
    #payrollTable thead th {
        font-size: 11px;
        letter-spacing: 0.35px;
        padding: 9px 8px;
        white-space: nowrap;
        vertical-align: middle;
    }
    #payrollTable tbody td {
        padding: 8px 8px;
        vertical-align: middle;
        font-size: 12.5px;
    }
    #payrollTable th.col-fit,
    #payrollTable td.col-fit {
        width: 1%;
        white-space: nowrap;
    }
    .payroll-att-grid {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 3px;
        max-width: 120px;
    }
    .payroll-att-grid .badge {
        font-size: 10.5px;
        padding: 2px 5px;
        font-weight: 600;
    }
    #payrollTable .btn-sm {
        padding: 4px 7px;
        font-size: 11.5px;
        line-height: 1.25;
    }
    #payrollTable .btn-sm svg {
        width: 12px !important;
        height: 12px !important;
        flex-shrink: 0;
    }
    #payrollTable .payslip-btn::after,
    #payrollTable .payslip-btn::before {
        content: none !important;
        display: none !important;
    }
</style>
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show mb-2" role="alert">
    <div class="alert-body">{{ session('error') }}</div>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif

<!-- 4 KPI Cards -->
<div class="row match-height mb-2">
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Net Payroll</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50" style="color: #111c38; font-weight: 700;">৳ <span id="kpiTotalNet">0.00</span></h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold" id="kpiMonthLabel">{{ $monthName }}</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38;"><i data-feather="briefcase"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Disbursed</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;">৳ <span id="kpiTotalPaid">0.00</span></h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Advances &amp; Settlements</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;"><i data-feather="check-circle"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-sm-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Remaining Payable</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-danger" style="font-weight: 700;">৳ <span id="kpiTotalDue">0.00</span></h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Month-End Balance</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455;"><i data-feather="alert-circle"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Payslips Ready</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-primary" style="font-weight: 700;" id="kpiPaidCount">0</h3>
                        <span class="badge badge-light-info py-25 px-50 font-weight-bold">Fully Paid Staff</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0;"><i data-feather="file-text"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Month</label>
                <select id="filter_month" class="form-control">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (int) $month === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Year</label>
                <select id="filter_year" class="form-control">
                    @for($y = date('Y') + 1; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (int) $branchId === (int) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="partial">Partial</option>
                    <option value="paid">Paid</option>
                </select>
            </div>
            <div class="col-md-3 col-8 form-group mb-1">
                <label class="small font-weight-bold">Search Employee</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Name, code, payslip #...">
            </div>
            <div class="col-md-1 col-4 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Payroll Table -->
<div class="card">
    <div class="card-body p-1 p-md-2">
        <div class="table-responsive payroll-table-wrap">
            <table id="payrollTable" class="table table-hover table-bordered align-middle w-100">
                <thead>
                    <tr>
                        <th class="text-center col-fit">#</th>
                        <th>Employee</th>
                        <th class="col-fit">Attendance</th>
                        <th class="text-right col-fit">Base</th>
                        <th class="text-right col-fit">Bonus</th>
                        <th class="text-right col-fit">Deduction</th>
                        <th class="text-right col-fit">Loan Ded.</th>
                        <th class="text-right col-fit">Net Salary</th>
                        <th class="text-right col-fit">Paid</th>
                        <th class="text-right col-fit">Due</th>
                        <th class="text-center col-fit">Status</th>
                        <th class="text-right col-fit">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Pay / Advance / Final Settlement Modal -->
<div class="modal fade" id="paySalaryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="paySalaryForm" class="modal-content">
            @csrf
            <input type="hidden" id="payPayrollId">
            <div class="modal-header">
                <h5 class="modal-title">Pay Salary / Advance — <span id="payModalEmp"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-1 bg-light d-flex justify-content-between flex-wrap" style="gap: 8px;">
                    <div>Net: <strong>৳<span id="payModalNet">0.00</span></strong></div>
                    <div class="text-success">Paid: <strong>৳<span id="payModalPaid">0.00</span></strong></div>
                    <div class="text-danger">Due: <strong>৳<span id="payModalDue">0.00</span></strong></div>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Amount (৳) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="payAmount" class="form-control" required>
                    </div>
                    <div class="col-6 form-group">
                        <label>Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" id="payDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Payment Type <span class="text-danger">*</span></label>
                        <select name="payment_type" id="payType" class="form-control" required>
                            <option value="advance">Mid-Month Advance</option>
                            <option value="installment">Installment</option>
                            <option value="final_settlement" selected>Final Settlement</option>
                        </select>
                    </div>
                    <div class="col-6 form-group">
                        <label>Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payMethod" class="form-control" required>
                            <option value="Cash">Cash</option>
                            <option value="Bank">Bank Transfer</option>
                            <option value="Bkash">Bkash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Reference / Trx ID</label>
                    <input type="text" name="reference_no" id="payRef" class="form-control" placeholder="Optional reference">
                </div>
                <div class="form-group mb-0">
                    <label>Note</label>
                    <textarea name="note" id="payNote" class="form-control" rows="2" placeholder="Optional note..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="savePayBtn" class="btn btn-success">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Bonus / Deduction Modal -->
<div class="modal fade" id="adjustSalaryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="adjustSalaryForm" class="modal-content">
            @csrf
            <input type="hidden" id="adjPayrollId">
            <div class="modal-header">
                <h5 class="modal-title">Adjust Bonus / Deduction — <span id="adjModalEmp"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-1 bg-light small">
                    <div>Base Salary: <strong>৳<span id="adjBase">0.00</span></strong> &bull; Absent Days: <strong class="text-danger" id="adjAbsent">0</strong></div>
                    <div id="adjLoanInfoRow" class="mt-25 text-danger" style="display:none;">
                        Loan Installment Deduction (Separate): <strong>- ৳<span id="adjLoanDeduction">0.00</span></strong>
                    </div>
                    <div class="mt-25 d-flex justify-content-between align-items-center">
                        <span>Suggested Absent Deduction: <strong class="text-danger">৳<span id="adjSuggested">0.00</span></strong></span>
                        <button type="button" id="applySuggestedDedBtn" class="btn btn-xs btn-outline-danger">Apply Suggested</button>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label>Bonus / Allowance (৳)</label>
                        <input type="number" step="0.01" min="0" name="bonus_amount" id="adjBonus" class="form-control" value="0">
                    </div>
                    <div class="col-6 form-group">
                        <label>Deduction (৳)</label>
                        <input type="number" step="0.01" min="0" name="deduction_amount" id="adjDeduction" class="form-control" value="0">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label>Adjustment Note</label>
                    <input type="text" name="deduction_note" id="adjNote" class="form-control" placeholder="e.g. Absent deduction / Performance bonus">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="saveAdjBtn" class="btn btn-primary">Save Adjustment</button>
            </div>
        </form>
    </div>
</div>

<!-- Payment History Modal -->
<div class="modal fade" id="historySalaryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Salary Payment History — <span id="histEmp"></span> (<span id="histPeriod"></span>)</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-2 bg-light small">
                    <div class="row">
                        <div class="col-6 col-md-3 mb-25">Base: <strong>৳<span id="histBase">0.00</span></strong></div>
                        <div class="col-6 col-md-3 mb-25 text-success">Bonus: <strong>+৳<span id="histBonus">0.00</span></strong></div>
                        <div class="col-6 col-md-3 mb-25 text-danger">Other Ded.: <strong>-৳<span id="histDed">0.00</span></strong></div>
                        <div class="col-6 col-md-3 mb-25 text-danger">Loan Ded.: <strong>-৳<span id="histLoanDed">0.00</span></strong></div>
                    </div>
                    <div id="histLoanBreakdownBox" class="mt-50 pt-50 border-top text-danger" style="display:none;"></div>
                </div>
                <div class="row mb-2">
                    <div class="col-4">Net Salary: <strong>৳<span id="histNet">0.00</span></strong></div>
                    <div class="col-4 text-success">Total Paid: <strong>৳<span id="histPaid">0.00</span></strong></div>
                    <div class="col-4 text-danger">Remaining Due: <strong>৳<span id="histDue">0.00</span></strong></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Ref / Note</th>
                                <th>Paid By</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="histTableBody">
                            <tr><td colspan="7" class="text-center text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var searchTimer = null;

    var table = $('#payrollTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        autoWidth: false,
        pageLength: 25,
        ajax: {
            url: "{{ route('admin.hr.payroll.index') }}",
            data: function(d) {
                d.month = $('#filter_month').val();
                d.year = $('#filter_year').val();
                d.branch_id = $('#filter_branch_id').val();
                d.status = $('#filter_status').val();
                d.search_text = $('#filter_search').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center col-fit' },
            { data: 'employee_info', orderable: false },
            { data: 'attendance_summary', orderable: false, searchable: false, className: 'col-fit' },
            { data: 'base_salary', orderable: false, className: 'text-right col-fit' },
            { data: 'bonus_col', orderable: false, className: 'text-right col-fit' },
            { data: 'deduction_col', orderable: false, className: 'text-right col-fit' },
            { data: 'loan_deduction_col', orderable: false, className: 'text-right col-fit' },
            { data: 'net_salary', orderable: false, className: 'text-right col-fit' },
            { data: 'paid_amount', orderable: false, className: 'text-right col-fit' },
            { data: 'due_amount', orderable: false, className: 'text-right col-fit' },
            { data: 'status_badge', orderable: false, className: 'text-center col-fit' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right col-fit' }
        ],
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiTotalNet').text(json.summary.total_net);
                $('#kpiTotalPaid').text(json.summary.total_paid);
                $('#kpiTotalDue').text(json.summary.total_due);
                $('#kpiPaidCount').text(json.summary.paid_count);

                var pendingLoans = parseInt(json.summary.pending_loan_count || 0, 10);
                var pendingLoanTotal = json.summary.pending_loan_total || '0.00';
                $('#pendingLoanBadge').text(pendingLoans);
                if (pendingLoans > 0) {
                    $('#adjustAllLoansBtn').attr('style', 'gap: 6px;').data('count', pendingLoans).data('total', pendingLoanTotal);
                } else {
                    $('#adjustAllLoansBtn').attr('style', 'gap: 6px; display: none !important;');
                }
            }
            var mText = $('#filter_month option:selected').text();
            var yText = $('#filter_year').val();
            $('#kpiMonthLabel').text(mText + ' ' + yText);
        }
    });

    $('#filter_month, #filter_year, #filter_branch_id, #filter_status').on('change', function() { table.ajax.reload(); });
    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });
    $('#resetFilters').on('click', function() {
        $('#filter_status, #filter_search').val('');
        $('#filter_branch_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    // Generate / Sync Month Payroll
    $('#generatePayrollBtn').on('click', function() {
        var btn = $(this).prop('disabled', true);
        $.post("{{ route('admin.hr.payroll.generate') }}", {
            _token: "{{ csrf_token() }}",
            month: $('#filter_month').val(),
            year: $('#filter_year').val(),
            branch_id: $('#filter_branch_id').val()
        }).done(function(res) {
            if (window.toastr) toastr.success(res.message || 'Payroll synced.');
            table.ajax.reload(null, false);
        }).fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to generate payroll.';
            if (window.toastr) toastr.error(msg); else alert(msg);
        }).always(function() { btn.prop('disabled', false); });
    });

    // Open Pay Modal
    $(document).on('click', '.paySalaryBtn', function() {
        var due = parseFloat($(this).data('due')) || 0;
        $('#payPayrollId').val($(this).data('id'));
        $('#payModalEmp').text($(this).data('employee'));
        $('#payModalNet').text(parseFloat($(this).data('net')).toFixed(2));
        $('#payModalPaid').text(parseFloat($(this).data('paid')).toFixed(2));
        $('#payModalDue').text(due.toFixed(2));
        $('#payAmount').attr('max', due.toFixed(2)).val(due.toFixed(2));
        $('#payRef, #payNote').val('');
        $('#paySalaryModal').modal('show');
    });

    $('#paySalaryForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#payPayrollId').val();
        var btn = $('#savePayBtn').prop('disabled', true).text('Saving...');
        $.post("{{ url('admin/hr/payroll') }}/" + id + "/pay", $(this).serialize())
            .done(function(res) {
                $('#paySalaryModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Payment recorded.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to record payment.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Confirm Payment'); });
    });

    // Bulk One-Click Loan Adjustment for Selected Month
    $('#adjustAllLoansBtn').on('click', function() {
        var cnt = $(this).data('count') || 0;
        var total = $(this).data('total') || '0.00';
        var mText = $('#filter_month option:selected').text();
        var yText = $('#filter_year').val();

        var proceed = function() {
            var btn = $('#adjustAllLoansBtn').prop('disabled', true);
            $.post("{{ route('admin.hr.payroll.adjust-all-loans') }}", {
                _token: "{{ csrf_token() }}",
                month: $('#filter_month').val(),
                year: $('#filter_year').val(),
                branch_id: $('#filter_branch_id').val()
            }).done(function(res) {
                if (window.toastr) toastr.success(res.message || 'Loans adjusted.');
                table.ajax.reload(null, false);
            }).fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to adjust loans.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            }).always(function() { btn.prop('disabled', false); });
        };

        if (window.Swal) {
            Swal.fire({
                title: 'Adjust Active Loans for ' + mText + ' ' + yText + '?',
                html: 'This will deduct active unpaid loan installments for <strong>' + cnt + ' employee(s)</strong> (Total: <strong class="text-danger">৳' + total + '</strong>) from their salary.<br><small class="text-muted">Already paid (manual/adjusted) months will be skipped automatically.</small>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Deduct from Salary',
                confirmButtonColor: '#ff9f43'
            }).then(function(r) { if (r.isConfirmed) proceed(); });
        } else if (confirm('Adjust active loans for ' + cnt + ' employee(s) (Total: ৳' + total + ')?')) {
            proceed();
        }
    });

    // Single-Row One-Click Loan Adjustment
    $(document).on('click', '.adjustLoanBtn', function() {
        var id = $(this).data('id');
        var emp = $(this).data('employee');
        var loanAmt = parseFloat($(this).data('loan-amount')) || 0;
        var breakdown = $(this).data('loan-breakdown') || '';
        var curNet = parseFloat($(this).data('net')) || 0;
        var curDue = parseFloat($(this).data('due')) || 0;
        var newNet = Math.max(0, curNet - loanAmt);
        var newDue = Math.max(0, curDue - loanAmt);

        var proceed = function() {
            $.post("{{ url('admin/hr/payroll') }}/" + id + "/adjust-loan", { _token: "{{ csrf_token() }}" })
                .done(function(res) {
                    if (window.toastr) toastr.success(res.message || 'Loan adjusted from salary.');
                    table.ajax.reload(null, false);
                })
                .fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to adjust loan.';
                    if (window.toastr) toastr.error(msg); else alert(msg);
                });
        };

        if (window.Swal) {
            Swal.fire({
                title: 'Deduct Loan from Salary?',
                html: '<div class="text-left small">'
                    + '<div><strong>Employee:</strong> ' + emp + '</div>'
                    + '<div><strong>Deduction Reason:</strong> <span class="text-danger">' + breakdown + '</span></div>'
                    + '<hr class="my-1">'
                    + '<div>Current Net Salary: <strong>৳' + curNet.toFixed(2) + '</strong> &rarr; New Net: <strong class="text-primary">৳' + newNet.toFixed(2) + '</strong></div>'
                    + '<div>Current Payable Due: <strong>৳' + curDue.toFixed(2) + '</strong> &rarr; New Due: <strong class="text-danger">৳' + newDue.toFixed(2) + '</strong></div>'
                    + '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Confirm Deduction (-৳' + loanAmt.toFixed(2) + ')',
                confirmButtonColor: '#ff9f43'
            }).then(function(r) { if (r.isConfirmed) proceed(); });
        } else if (confirm('Deduct ৳' + loanAmt.toFixed(2) + ' from ' + emp + ' salary for: ' + breakdown + '?')) {
            proceed();
        }
    });

    // Open Adjust Modal
    $(document).on('click', '.adjustSalaryBtn', function() {
        $('#adjPayrollId').val($(this).data('id'));
        $('#adjModalEmp').text($(this).data('employee'));
        $('#adjBase').text(parseFloat($(this).data('base')).toFixed(2));
        $('#adjAbsent').text($(this).data('absent'));
        $('#adjSuggested').text(parseFloat($(this).data('suggested')).toFixed(2));
        $('#adjBonus').val(parseFloat($(this).data('bonus')).toFixed(2));
        $('#adjDeduction').val(parseFloat($(this).data('deduction')).toFixed(2));
        $('#adjNote').val($(this).data('note') || '');
        var loanDed = parseFloat($(this).data('loan-deduction')) || 0;
        if (loanDed > 0) {
            $('#adjLoanDeduction').text(loanDed.toFixed(2));
            $('#adjLoanInfoRow').show();
        } else {
            $('#adjLoanInfoRow').hide();
        }
        $('#adjustSalaryModal').modal('show');
    });

    $('#applySuggestedDedBtn').on('click', function() {
        $('#adjDeduction').val($('#adjSuggested').text());
        if (!$('#adjNote').val()) {
            $('#adjNote').val('Absent deduction (' + $('#adjAbsent').text() + ' day(s))');
        }
    });

    $('#adjustSalaryForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#adjPayrollId').val();
        var btn = $('#saveAdjBtn').prop('disabled', true).text('Saving...');
        $.post("{{ url('admin/hr/payroll') }}/" + id + "/adjust", $(this).serialize())
            .done(function(res) {
                $('#adjustSalaryModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Updated.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to adjust.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Save Adjustment'); });
    });

    // Open History Modal
    $(document).on('click', '.historySalaryBtn', function() {
        var id = $(this).data('id');
        $('#histEmp').text($(this).data('employee'));
        $('#histTableBody').html('<tr><td colspan="7" class="text-center text-muted">Loading...</td></tr>');
        $('#historySalaryModal').modal('show');

        $.get("{{ url('admin/hr/payroll') }}/" + id + "/payments", function(res) {
            $('#histPeriod').text(res.period || '');
            $('#histBase').text(res.base_salary || '0.00');
            $('#histBonus').text(res.bonus_amount || '0.00');
            $('#histDed').text(res.deduction_amount || '0.00');
            $('#histLoanDed').text(res.loan_deduction || '0.00');
            $('#histNet').text(res.net_salary || '0.00');
            $('#histPaid').text(res.paid_amount || '0.00');
            $('#histDue').text(res.due_amount || '0.00');

            if (res.loan_deductions && res.loan_deductions.length > 0) {
                var loanItems = $.map(res.loan_deductions, function(ld) {
                    return '<strong>' + ld.loan_no + '</strong> (Inst. #' + ld.installment_no + (ld.total_months ? '/' + ld.total_months : '') + ': -৳' + ld.amount + ')';
                });
                $('#histLoanBreakdownBox').html('<strong>Loan Deduction Breakdown:</strong> ' + loanItems.join(', ')).show();
            } else {
                $('#histLoanBreakdownBox').hide();
            }

            if (!res.payments || res.payments.length === 0) {
                $('#histTableBody').html('<tr><td colspan="7" class="text-center text-muted">No salary payments recorded yet for this month.</td></tr>');
                return;
            }
            var html = '';
            $.each(res.payments, function(i, p) {
                html += '<tr>'
                    + '<td>' + (i + 1) + '</td>'
                    + '<td class="text-nowrap">' + p.date + '</td>'
                    + '<td><span class="badge badge-light-primary">' + p.type + '</span></td>'
                    + '<td>' + p.method + '</td>'
                    + '<td>' + (p.reference !== '-' ? ('<strong>' + p.reference + '</strong> ') : '') + (p.note !== '-' ? p.note : '') + '</td>'
                    + '<td>' + p.paid_by + '</td>'
                    + '<td class="text-right font-weight-bold text-success text-nowrap">৳' + p.amount + '</td>'
                    + '</tr>';
            });
            $('#histTableBody').html(html);
        });
    });
});
</script>
@endpush
