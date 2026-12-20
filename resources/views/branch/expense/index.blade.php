@extends('layouts.branch')
@section('title', 'Branch Expenses')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 10px;">
    <div>
        <h2 class="mb-0 font-weight-bold" style="color: #111c38;">{{ $isMainBranch ? 'Expenses (All Branches)' : 'Branch Expenses' }}</h2>
        <small class="text-muted">Track expense wallet balance, deposits, daily expenses, and PDF reports</small>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
        <a href="{{ route('branch.expenses.deposit.history') }}" class="btn btn-outline-info d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="list" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Deposit History</span>
        </a>
        @if(auth('branch')->user()->can('expense.create'))
        <a href="{{ route('branch.expenses.deposit.create') }}" class="btn btn-success d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="plus-circle" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Deposit Money</span>
        </a>
        <a href="{{ route('branch.expenses.create') }}" class="btn btn-primary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="plus" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Add Expense</span>
        </a>
        @endif
    </div>
</div>

<!-- 3 Summary KPI Cards (FieldOra stat-card style) -->
<div class="row match-height mb-2">
    <div class="col-md-4 col-12 mb-1 mb-md-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Current Balance</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-primary" style="font-weight: 700;">
                            ৳ <span id="kpiBalance">{{ number_format($balance, 2) }}</span>
                        </h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">Deposited &minus; Expenses</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0;">
                        <i data-feather="dollar-sign"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-12 mb-1 mb-md-0">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Expenses</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-danger" style="font-weight: 700;">
                            ৳ <span id="kpiExpenses">{{ number_format($totalExpenses, 2) }}</span>
                        </h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Total Spent</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455;">
                        <i data-feather="trending-down"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Deposited</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;">
                            ৳ <span id="kpiDeposits">{{ number_format($totalDeposits, 2) }}</span>
                        </h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Fund Added</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;">
                        <i data-feather="trending-up"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            @if($isMainBranch)
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Expense Type</label>
                <select id="filter_expense_type_id" class="form-control select2">
                    <option value="">All Types</option>
                    @foreach($expenseTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Start Date</label>
                <input type="date" id="filter_start_date" class="form-control">
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">End Date</label>
                <input type="date" id="filter_end_date" class="form-control">
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <label class="small font-weight-bold">Search</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Type, note, trx...">
            </div>
            <div class="col-md-2 col-6 form-group mb-1 d-flex" style="gap: 6px;">
                <button type="button" id="resetExpenseFilter" class="btn btn-outline-secondary flex-fill">Reset</button>
                <a href="{{ route('branch.expenses.export-pdf') }}" id="downloadPdfBtn" class="btn btn-danger d-inline-flex align-items-center justify-content-center text-nowrap" style="gap: 4px;" title="Download PDF">
                    <i data-feather="file-text" style="width: 14px; height: 14px; flex-shrink: 0;"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Expense List Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="expensesTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Date</th>
                        @if($isMainBranch)
                        <th>Branch</th>
                        @endif
                        <th>Expense Type</th>
                        <th>Payment Method</th>
                        <th>Description / Attachment</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var isMainBranch = @json($isMainBranch);
    var pdfBaseUrl = "{{ route('branch.expenses.export-pdf') }}";
    var searchTimer = null;

    var columns = [
        { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
        { data: 'date', name: 'date', className: 'text-nowrap' }
    ];
    if (isMainBranch) {
        columns.push({ data: 'branch_name', orderable: false, searchable: false });
    }
    columns = columns.concat([
        { data: 'expense_type', orderable: false },
        { data: 'payment_info', orderable: false, searchable: false },
        { data: 'description', orderable: false },
        { data: 'amount', name: 'amount', className: 'text-right text-nowrap' },
        { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
    ]);

    var table = $('#expensesTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 20,
        ajax: {
            url: "{{ route('branch.expenses.index') }}",
            data: function(d) {
                if (isMainBranch) d.branch_id = $('#filter_branch_id').val();
                d.expense_type_id = $('#filter_expense_type_id').val();
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
                d.search_text = $('#filter_search').val();
            }
        },
        columns: columns,
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiBalance').text(json.summary.balance);
                $('#kpiExpenses').text(json.summary.total_expenses);
                $('#kpiDeposits').text(json.summary.total_deposits);
            }
        }
    });

    function syncPdfLink() {
        var params = new URLSearchParams();
        if (isMainBranch && $('#filter_branch_id').val()) params.set('branch_id', $('#filter_branch_id').val());
        if ($('#filter_expense_type_id').val()) params.set('expense_type_id', $('#filter_expense_type_id').val());
        if ($('#filter_start_date').val()) params.set('start_date', $('#filter_start_date').val());
        if ($('#filter_end_date').val()) params.set('end_date', $('#filter_end_date').val());
        var qs = params.toString();
        $('#downloadPdfBtn').attr('href', qs ? (pdfBaseUrl + '?' + qs) : pdfBaseUrl);
    }

    $('#filter_branch_id, #filter_expense_type_id, #filter_start_date, #filter_end_date').on('change', function() {
        syncPdfLink();
        table.ajax.reload();
    });

    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });

    $('#resetExpenseFilter').on('click', function() {
        $('#filter_start_date, #filter_end_date, #filter_search').val('');
        $('#filter_expense_type_id').val('').trigger('change.select2');
        if (isMainBranch) $('#filter_branch_id').val('').trigger('change.select2');
        syncPdfLink();
        table.ajax.reload();
    });

    $(document).on('click', '.deleteExpenseBtn', function() {
        var id = $(this).data('id');
        window.fieldoraConfirm('Are you sure you want to delete this expense?', function() {
            $.ajax({
                url: "{{ url('branch/expenses') }}/" + id,
                type: 'POST',
                data: { _token: "{{ csrf_token() }}", _method: 'DELETE' },
                success: function(res) {
                    if (window.toastr) toastr.success(res.message || 'Expense deleted.');
                    table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to delete.';
                    if (window.toastr) toastr.error(msg);
                }
            });
        }, 'Yes, delete');
    });
});
</script>
@endpush
