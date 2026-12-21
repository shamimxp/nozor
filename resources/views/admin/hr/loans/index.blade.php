@extends('layouts.admin')
@section('title', 'Employee Loans')

@section('content-header-right')
<div class="d-inline-flex align-items-center flex-wrap justify-content-end" style="gap: 8px;">
    <a href="{{ route('admin.hr.payroll.index') }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="file-text" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Go to Payroll</span>
    </a>
    @if($canCreate)
    <button type="button" id="addLoanBtn" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="plus-circle" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Add New Loan</span>
    </button>
    @endif
</div>
@endsection

@section('content')
<style>
    #loansTable {
        width: 100% !important;
        margin-bottom: 0;
    }
    #loansTable thead th {
        font-size: 11.5px;
        letter-spacing: 0.4px;
        padding: 10px 10px;
        white-space: nowrap;
        vertical-align: middle;
    }
    #loansTable tbody td {
        padding: 10px 10px;
        vertical-align: middle;
        font-size: 13px;
    }
    .loan-act-btn {
        padding: 4px 8px !important;
        font-size: 11.5px !important;
        line-height: 1.25 !important;
        gap: 4px;
    }
    .loan-act-btn svg {
        width: 13px !important;
        height: 13px !important;
        flex-shrink: 0;
    }
    #loanHistoryModal .modal-dialog {
        max-width: 1140px;
        width: 95%;
        margin: 1.75rem auto !important;
    }
    #loanHistoryTable thead th {
        font-size: 11px;
        letter-spacing: 0.4px;
        padding: 9px 10px;
        white-space: nowrap;
        vertical-align: middle;
    }
    #loanHistoryTable tbody td {
        padding: 8px 10px;
        vertical-align: middle;
        font-size: 12.5px;
    }
</style>
<!-- 4 KPI Cards -->
<div class="row match-height mb-2">
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Active Loans</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-primary" style="font-weight: 700;" id="kpiActiveCount">0</h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">Currently Running</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0;"><i data-feather="credit-card"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Principal</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50" style="color: #111c38; font-weight: 700;">৳ <span id="kpiTotalPrincipal">0.00</span></h3>
                        <span class="badge badge-light-secondary py-25 px-50 font-weight-bold">Active &amp; Completed</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38;"><i data-feather="briefcase"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-sm-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Recovered</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;">৳ <span id="kpiTotalRecovered">0.00</span></h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Salary &amp; Manual</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;"><i data-feather="check-circle"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Outstanding Due</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-danger" style="font-weight: 700;">৳ <span id="kpiTotalOutstanding">0.00</span></h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Remaining Receivable</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455;"><i data-feather="alert-circle"></i></div>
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
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Employee</label>
                <select id="filter_employee_id" class="form-control select2">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->employee_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="active">Active</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <div class="col-md-4 col-6 form-group mb-1">
                <label class="small font-weight-bold">Search</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Loan #, employee name, code, note...">
            </div>
            <div class="col-md-1 col-12 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Loans Table -->
<div class="card">
    <div class="card-body p-1 p-md-2">
        <div class="table-responsive">
            <table id="loansTable" class="table table-hover table-bordered align-middle w-100">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 36px;">#</th>
                        <th style="width: 12%;">Loan No</th>
                        <th style="width: 18%;">Employee</th>
                        <th class="text-right" style="width: 10%;">Loan Amount</th>
                        <th class="text-right" style="width: 11%;">Monthly EMI</th>
                        <th style="width: 12%;">Period</th>
                        <th style="width: 15%;">Repayment</th>
                        <th class="text-center" style="width: 7%;">Status</th>
                        <th class="text-right" style="width: 15%;">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Create / Edit Loan Modal -->
<div class="modal fade" id="loanFormModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="loanForm" class="modal-content">
            @csrf
            <input type="hidden" id="loanEditId">
            <div class="modal-header">
                <h5 class="modal-title" id="loanFormTitle">Assign New Employee Loan</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group position-relative" id="loanEmployeeWrap">
                    <label>Employee <span class="text-danger">*</span></label>
                    <select name="employee_id" id="loanEmployeeId" class="form-control" required style="width: 100%;">
                        <option value="">-- Select Employee --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">
                                {{ $emp->name }} ({{ $emp->employee_code }}) — Salary: ৳{{ number_format((float) $emp->monthly_salary, 0) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row">
                    <div class="col-6 form-group">
                        <label>Loan Amount (৳) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1" name="loan_amount" id="loanAmount" class="form-control" placeholder="e.g. 15000" required>
                    </div>
                    <div class="col-6 form-group">
                        <label>Tenure / Months <span class="text-danger">*</span></label>
                        <input type="number" step="1" min="1" max="120" name="total_months" id="loanMonths" class="form-control" value="6" required>
                        <div class="d-flex flex-wrap mt-50" style="gap: 4px;">
                            @foreach([3, 6, 12, 18, 24] as $mOpt)
                                <button type="button" class="btn btn-sm btn-outline-secondary py-25 px-50 quickMonthBtn" style="font-size: 11px;" data-months="{{ $mOpt }}">{{ $mOpt }}m</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 form-group">
                        <label>Deduction Start Month <span class="text-danger">*</span></label>
                        <select name="start_month" id="loanStartMonth" class="form-control" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ (int) date('n') === $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-6 form-group">
                        <label>Deduction Start Year <span class="text-danger">*</span></label>
                        <select name="start_year" id="loanStartYear" class="form-control" required>
                            @for($y = date('Y') + 2; $y >= 2023; $y--)
                                <option value="{{ $y }}" {{ (int) date('Y') === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <!-- Live EMI Preview Box -->
                <div class="border rounded p-1 mb-1 bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small font-weight-bold text-muted">Monthly Deduction (EMI):</span>
                        <strong class="text-primary" style="font-size: 16px;">৳ <span id="previewEmi">0.00</span> / month</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-25 small">
                        <span class="text-muted">Repayment Period:</span>
                        <strong id="previewPeriod">-</strong>
                    </div>
                    <div class="small text-muted mt-25" id="previewRoundingNote" style="display:none;"></div>
                </div>

                <div class="form-group mb-0">
                    <label>Note / Purpose</label>
                    <textarea name="note" id="loanNote" class="form-control" rows="2" placeholder="Optional reason or remarks..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="saveLoanBtn" class="btn btn-primary">Save as Pending</button>
            </div>
        </form>
    </div>
</div>

<!-- Manual Pay Installment Modal -->
<div class="modal fade" id="payInstallmentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="payInstallmentForm" class="modal-content">
            @csrf
            <input type="hidden" id="payLoanId">
            <div class="modal-header">
                <h5 class="modal-title">Manual Loan Installment — <span id="payLoanNoLabel"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-50 px-1 small mb-1">
                    <strong>Employee:</strong> <span id="payLoanEmpLabel"></span><br>
                    Paying a month's installment manually will automatically mark that month as <strong>Paid</strong> so it will <strong>not</strong> be deducted again from salary.
                </div>

                <div class="form-group">
                    <label>Select Unpaid Installment Month <span class="text-danger">*</span></label>
                    <select name="installment_id" id="payInstallmentSelect" class="form-control" required></select>
                </div>

                <div class="row">
                    <div class="col-6 form-group">
                        <label>Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" id="payInstDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-6 form-group">
                        <label>Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payInstMethod" class="form-control" required>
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
                    <input type="text" name="reference_no" id="payInstRef" class="form-control" placeholder="Optional reference">
                </div>

                <div class="form-group mb-0">
                    <label>Note</label>
                    <textarea name="note" id="payInstNote" class="form-control" rows="2" placeholder="Optional note..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="confirmPayInstBtn" class="btn btn-success">Confirm Manual Payment</button>
            </div>
        </form>
    </div>
</div>

<!-- Loan Installment History Modal -->
<div class="modal fade" id="loanHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Loan Schedule &amp; Repayment History — <span id="histLoanNo"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center flex-wrap pb-75 mb-75 border-bottom small" style="gap: 10px;">
                        <div><strong>Employee:</strong> <span id="histLoanEmp">-</span> <span class="badge badge-light-primary" id="histLoanCode">-</span></div>
                        <div><strong>Deduction Period:</strong> <span id="histLoanPeriod" class="font-weight-bold">-</span></div>
                        <div><strong>Status:</strong> <span id="histLoanStatus" class="badge badge-light-primary text-uppercase font-weight-bold">-</span></div>
                    </div>
                    <div class="row text-center text-md-left small">
                        <div class="col-6 col-md-3 mb-50 mb-md-0">
                            <div class="text-muted">Loan Amount</div>
                            <strong style="font-size: 14px;">৳<span id="histLoanAmt">0.00</span></strong>
                        </div>
                        <div class="col-6 col-md-3 mb-50 mb-md-0">
                            <div class="text-muted">Monthly EMI</div>
                            <strong style="font-size: 14px;">৳<span id="histLoanEmi">0.00</span></strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted">Total Paid</div>
                            <strong class="text-success" style="font-size: 14px;">৳<span id="histLoanPaid">0.00</span> <small>(<span id="histLoanPaidMonths">0</span>/<span id="histLoanTotalMonths">0</span>)</small></strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="text-muted">Remaining Due</div>
                            <strong class="text-danger" style="font-size: 14px;">৳<span id="histLoanRem">0.00</span></strong>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="loanHistoryTable" class="table table-bordered table-hover table-sm mb-0 w-100">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 42px;">#</th>
                                <th style="width: 13%;">Month</th>
                                <th class="text-right" style="width: 11%;">Installment</th>
                                <th class="text-center" style="width: 9%;">Status</th>
                                <th style="width: 14%;">Source</th>
                                <th style="width: 12%;">Payment Date</th>
                                <th style="width: 29%;">Method / Ref / Note</th>
                                <th style="width: 10%;">Paid By</th>
                            </tr>
                        </thead>
                        <tbody id="histLoanTableBody">
                            <tr><td colspan="8" class="text-center text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var searchTimer = null;
    var monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    // Initialize Select2 inside modal anchored to its relative wrapper so dropdown aligns cleanly
    if ($.fn.select2) {
        $('#loanEmployeeId').select2({
            dropdownParent: $('#loanEmployeeWrap'),
            width: '100%',
            placeholder: '-- Select Employee --'
        });
    }

    function updateEmiPreview() {
        var amount = parseFloat($('#loanAmount').val()) || 0;
        var months = parseInt($('#loanMonths').val(), 10) || 0;
        var sMonth = parseInt($('#loanStartMonth').val(), 10) || 1;
        var sYear = parseInt($('#loanStartYear').val(), 10) || new Date().getFullYear();

        if (amount > 0 && months >= 1) {
            var baseEmi = Math.floor((amount / months) * 100) / 100;
            var lastEmi = Math.round((amount - (baseEmi * (months - 1))) * 100) / 100;
            $('#previewEmi').text(baseEmi.toFixed(2));

            var endTotal = (sYear * 12 + (sMonth - 1)) + (months - 1);
            var endYear = Math.floor(endTotal / 12);
            var endMonth = (endTotal % 12) + 1;
            $('#previewPeriod').text(monthNames[sMonth - 1] + ' ' + sYear + ' → ' + monthNames[endMonth - 1] + ' ' + endYear + ' (' + months + ' mo)');

            if (Math.abs(lastEmi - baseEmi) >= 0.01) {
                $('#previewRoundingNote').text('Note: Final installment (Month ' + months + ') will be ৳' + lastEmi.toFixed(2) + ' to match exact principal.').show();
            } else {
                $('#previewRoundingNote').hide();
            }
        } else {
            $('#previewEmi').text('0.00');
            $('#previewPeriod').text('-');
            $('#previewRoundingNote').hide();
        }
    }

    $('#loanAmount, #loanMonths, #loanStartMonth, #loanStartYear').on('input change', updateEmiPreview);
    $('.quickMonthBtn').on('click', function() {
        var m = $(this).data('months');
        $('#loanMonths').val(m).trigger('input');
        $('.quickMonthBtn').removeClass('btn-primary').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('btn-primary');
    });

    var table = $('#loansTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        autoWidth: false,
        pageLength: 25,
        ajax: {
            url: "{{ route('admin.hr.loans.index') }}",
            data: function(d) {
                d.branch_id = $('#filter_branch_id').val();
                d.employee_id = $('#filter_employee_id').val();
                d.status = $('#filter_status').val();
                d.search_text = $('#filter_search').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'loan_no_col', orderable: false },
            { data: 'employee_info', orderable: false },
            { data: 'loan_amount_col', orderable: false, className: 'text-right text-nowrap' },
            { data: 'installment_info', orderable: false, className: 'text-right text-nowrap' },
            { data: 'period_range', orderable: false, className: 'text-nowrap' },
            { data: 'progress_col', orderable: false },
            { data: 'status_badge', orderable: false, className: 'text-center' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 13, height: 13 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiActiveCount').text(json.summary.active_count);
                $('#kpiTotalPrincipal').text(json.summary.total_principal);
                $('#kpiTotalRecovered').text(json.summary.total_recovered);
                $('#kpiTotalOutstanding').text(json.summary.total_outstanding);
            }
        }
    });

    $('#filter_branch_id, #filter_employee_id, #filter_status').on('change', function() { table.ajax.reload(); });
    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });
    $('#resetFilters').on('click', function() {
        $('#filter_status, #filter_search').val('');
        $('#filter_branch_id, #filter_employee_id').val('').trigger('change.select2');
        table.ajax.reload();
    });

    // Open Create Modal
    $('#addLoanBtn').on('click', function() {
        $('#loanEditId').val('');
        $('#loanFormTitle').text('Assign New Employee Loan');
        $('#saveLoanBtn').text('Save as Pending');
        $('#loanForm')[0].reset();
        $('#loanEmployeeId').val('').trigger('change.select2');
        $('#loanStartMonth').val("{{ (int) date('n') }}");
        $('#loanStartYear').val("{{ (int) date('Y') }}");
        $('#loanMonths').val(6);
        updateEmiPreview();
        $('#loanFormModal').modal('show');
    });

    // Open Edit Modal (Pending loans only)
    $(document).on('click', '.editLoanBtn', function() {
        $('#loanEditId').val($(this).data('id'));
        $('#loanFormTitle').text('Edit Pending Loan');
        $('#saveLoanBtn').text('Update Pending Loan');
        $('#loanEmployeeId').val($(this).data('employee-id')).trigger('change.select2');
        $('#loanAmount').val($(this).data('amount'));
        $('#loanMonths').val($(this).data('months'));
        $('#loanStartYear').val($(this).data('start-year'));
        $('#loanStartMonth').val($(this).data('start-month'));
        $('#loanNote').val($(this).data('note') || '');
        updateEmiPreview();
        $('#loanFormModal').modal('show');
    });

    // Submit Create / Edit
    $('#loanForm').on('submit', function(e) {
        e.preventDefault();
        var editId = $('#loanEditId').val();
        var url = editId ? ("{{ url('admin/hr/loans') }}/" + editId) : "{{ route('admin.hr.loans.store') }}";
        var data = $(this).serialize();
        if (editId) {
            data += '&_method=PUT';
        }
        var btn = $('#saveLoanBtn').prop('disabled', true);
        $.post(url, data)
            .done(function(res) {
                $('#loanFormModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Saved.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to save loan.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            })
            .always(function() { btn.prop('disabled', false); });
    });

    // Activate Loan
    $(document).on('click', '.activateLoanBtn', function() {
        var id = $(this).data('id');
        var loanNo = $(this).data('loan-no');
        var emp = $(this).data('employee');

        var proceed = function() {
            $.post("{{ url('admin/hr/loans') }}/" + id + "/activate", { _token: "{{ csrf_token() }}" })
                .done(function(res) {
                    if (window.toastr) toastr.success(res.message || 'Loan activated.');
                    table.ajax.reload(null, false);
                })
                .fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to activate.';
                    if (window.toastr) toastr.error(msg); else alert(msg);
                });
        };

        if (window.Swal) {
            Swal.fire({
                title: 'Activate Loan ' + loanNo + '?',
                text: 'Once activated for ' + emp + ', loan terms cannot be edited (only Delete, Manual Pay, or Salary Adjustment).',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Activate',
                confirmButtonColor: '#28c76f'
            }).then(function(r) { if (r.isConfirmed) proceed(); });
        } else if (confirm('Activate Loan ' + loanNo + ' for ' + emp + '?')) {
            proceed();
        }
    });

    // Open Manual Pay Installment Modal
    $(document).on('click', '.payInstallmentBtn', function() {
        var id = $(this).data('id');
        var loanNo = $(this).data('loan-no');
        var emp = $(this).data('employee');
        var list = $(this).data('installments') || [];

        $('#payLoanId').val(id);
        $('#payLoanNoLabel').text(loanNo);
        $('#payLoanEmpLabel').text(emp);
        $('#payInstRef, #payInstNote').val('');

        var $sel = $('#payInstallmentSelect').empty();
        $.each(list, function(i, inst) {
            $sel.append('<option value="' + inst.id + '">Installment #' + inst.installment_no + ' — ' + inst.period + ' (৳' + parseFloat(inst.amount).toFixed(2) + ')</option>');
        });

        $('#payInstallmentModal').modal('show');
    });

    $('#payInstallmentForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#payLoanId').val();
        var btn = $('#confirmPayInstBtn').prop('disabled', true).text('Saving...');
        $.post("{{ url('admin/hr/loans') }}/" + id + "/pay-installment", $(this).serialize())
            .done(function(res) {
                $('#payInstallmentModal').modal('hide');
                if (window.toastr) toastr.success(res.message || 'Installment paid.');
                table.ajax.reload(null, false);
            })
            .fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to pay installment.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            })
            .always(function() { btn.prop('disabled', false).text('Confirm Manual Payment'); });
    });

    // View History Modal
    $(document).on('click', '.historyLoanBtn', function() {
        var id = $(this).data('id');
        $('#histLoanNo').text($(this).data('loan-no'));
        $('#histLoanTableBody').html('<tr><td colspan="8" class="text-center text-muted">Loading...</td></tr>');
        $('#loanHistoryModal').modal('show');

        $.get("{{ url('admin/hr/loans') }}/" + id + "/history", function(res) {
            $('#histLoanEmp').text(res.employee);
            $('#histLoanCode').text(res.employee_code);
            $('#histLoanPeriod').text(res.period_range);
            $('#histLoanStatus').text(res.status);
            $('#histLoanAmt').text(res.loan_amount);
            $('#histLoanEmi').text(res.monthly_installment);
            $('#histLoanPaid').text(res.paid_amount);
            $('#histLoanPaidMonths').text(res.paid_months);
            $('#histLoanTotalMonths').text(res.total_months);
            $('#histLoanRem').text(res.remaining_amount);

            if (!res.installments || res.installments.length === 0) {
                $('#histLoanTableBody').html('<tr><td colspan="8" class="text-center text-muted">No installments found.</td></tr>');
                return;
            }

            var html = '';
            $.each(res.installments, function(i, inst) {
                var stBadge = inst.status === 'paid'
                    ? '<span class="badge badge-light-success">PAID</span>'
                    : '<span class="badge badge-light-warning">UNPAID</span>';
                var srcBadge = inst.source_code === 'salary_adjustment'
                    ? '<span class="badge badge-light-primary">Salary Adj.</span>' + (inst.payslip_no ? '<div class="small text-muted">' + inst.payslip_no + '</div>' : '')
                    : (inst.source_code === 'manual' ? '<span class="badge badge-light-info">Manual</span>' : '<span class="text-muted">-</span>');
                var topLine = [];
                if (inst.payment_method && inst.payment_method !== '-') topLine.push('<strong>' + inst.payment_method + '</strong>');
                if (inst.reference_no && inst.reference_no !== '-') topLine.push('<span class="text-muted">Ref:</span> ' + inst.reference_no);
                var noteHtml = (inst.note && inst.note !== '-') ? '<div class="small text-muted" style="line-height: 1.3;">' + inst.note + '</div>' : '';
                var detailsHtml = (topLine.length ? '<div>' + topLine.join(' &bull; ') + '</div>' : '') + noteHtml;

                html += '<tr>'
                    + '<td class="text-center">' + inst.installment_no + '</td>'
                    + '<td class="text-nowrap font-weight-bold">' + inst.period + '</td>'
                    + '<td class="text-right text-nowrap font-weight-bold">৳' + inst.amount + '</td>'
                    + '<td class="text-center text-nowrap">' + stBadge + '</td>'
                    + '<td class="text-nowrap">' + srcBadge + '</td>'
                    + '<td class="text-nowrap">' + inst.payment_date + '</td>'
                    + '<td>' + (detailsHtml || '-') + '</td>'
                    + '<td class="text-nowrap">' + inst.paid_by + '</td>'
                    + '</tr>';
            });
            $('#histLoanTableBody').html(html);
        });
    });

    // Delete Loan
    $(document).on('click', '.deleteLoanBtn', function() {
        var id = $(this).data('id');
        var loanNo = $(this).data('loan-no');
        var hasPaid = $(this).data('has-paid') == 1;

        if (hasPaid) {
            var warn = 'Cannot delete ' + loanNo + ' because one or more installments have already been paid/adjusted.';
            if (window.toastr) toastr.warning(warn); else alert(warn);
            return;
        }

        var proceed = function() {
            $.ajax({
                url: "{{ url('admin/hr/loans') }}/" + id,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" }
            }).done(function(res) {
                if (window.toastr) toastr.success(res.message || 'Deleted.');
                table.ajax.reload(null, false);
            }).fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to delete.';
                if (window.toastr) toastr.error(msg); else alert(msg);
            });
        };

        if (window.Swal) {
            Swal.fire({
                title: 'Delete Loan ' + loanNo + '?',
                text: 'This will remove the loan and its unpaid installment schedule.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                confirmButtonColor: '#ea5455'
            }).then(function(r) { if (r.isConfirmed) proceed(); });
        } else if (confirm('Delete Loan ' + loanNo + '?')) {
            proceed();
        }
    });
});
</script>
@endpush
