@extends('layouts.branch')
@section('title', 'Expense Deposit History')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 10px;">
    <div>
        <h2 class="mb-0 font-weight-bold" style="color: #111c38;">Deposit History</h2>
        <small class="text-muted">All funds deposited into the expense wallet</small>
    </div>
    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
        @if(auth('branch')->user()->can('expense.create'))
        <a href="{{ route('branch.expenses.deposit.create') }}" class="btn btn-success d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="plus-circle" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Deposit Money</span>
        </a>
        @endif
        <a href="{{ route('branch.expenses.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
            <i data-feather="arrow-left" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
            <span>Back to Expenses</span>
        </a>
    </div>
</div>

<!-- Summary KPI Card -->
<div class="row match-height mb-2">
    <div class="col-md-4 col-12">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start w-100">
                    <div>
                        <span class="fieldora-stat-label d-block">Total Deposited</span>
                        <h3 class="fieldora-stat-value mt-25 mb-50 text-success" style="font-weight: 700;">
                            ৳ <span id="kpiTotalDeposited">0.00</span>
                        </h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Filtered Total</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f;">
                        <i data-feather="trending-up"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            @if($isMainBranch)
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">Start Date</label>
                <input type="date" id="filter_start_date" class="form-control">
            </div>
            <div class="col-md-3 col-6 form-group mb-1">
                <label class="small font-weight-bold">End Date</label>
                <input type="date" id="filter_end_date" class="form-control">
            </div>
            <div class="col-md-2 col-6 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="depositHistoryTable" class="table table-hover table-bordered w-100">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Date</th>
                        @if($isMainBranch)
                        <th>Branch</th>
                        @endif
                        <th>Method</th>
                        <th>Recorded By</th>
                        <th>Description</th>
                        <th class="text-right">Amount</th>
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

    var columns = [
        { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
        { data: 'date', name: 'date', className: 'text-nowrap' }
    ];
    if (isMainBranch) {
        columns.push({ data: 'branch_name', orderable: false, searchable: false });
    }
    columns = columns.concat([
        { data: 'method', orderable: false, searchable: false },
        { data: 'recorded_by', orderable: false, searchable: false },
        { data: 'description', orderable: false },
        { data: 'amount', name: 'amount', className: 'text-right text-nowrap' }
    ]);

    var table = $('#depositHistoryTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 20,
        ajax: {
            url: "{{ route('branch.expenses.deposit.history') }}",
            data: function(d) {
                if (isMainBranch) d.branch_id = $('#filter_branch_id').val();
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
            }
        },
        columns: columns,
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && typeof json.total_deposited !== 'undefined') {
                $('#kpiTotalDeposited').text(json.total_deposited);
            }
        }
    });

    $('#filter_branch_id, #filter_start_date, #filter_end_date').on('change', function() { table.ajax.reload(); });
    $('#resetFilters').on('click', function() {
        $('#filter_start_date, #filter_end_date').val('');
        if (isMainBranch) $('#filter_branch_id').val('').trigger('change.select2');
        table.ajax.reload();
    });
});
</script>
@endpush
