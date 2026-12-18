@extends('layouts.branch')
@section('title', 'Vendor Purchase Due Summary')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
    <div>
        <h2 class="mb-0">Vendor Due History &amp; Summary</h2>
        <small class="text-muted">
            @if($isMainBranch)
                Main Branch View — Filter by any branch or view all branches combined
            @else
                Branch Scope: <strong>{{ $currentBranch?->name ?? 'Current Branch' }}</strong> (Only vendors ordered by this branch)
            @endif
        </small>
    </div>
    <div class="d-flex flex-wrap" style="gap: 8px;">
        <a href="{{ route('branch.purchase.vendor-history-pdf') }}" id="exportPdfBtn" class="btn btn-primary btn-sm d-inline-flex align-items-center">
            <i data-feather="file-text" class="mr-25"></i> Export PDF
        </a>
        <a href="{{ route('branch.purchase.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center">
            <i data-feather="arrow-left" class="mr-25"></i> Back to Purchases
        </a>
    </div>
</div>

<!-- Summary KPI Cards (FieldOra stat-card style) -->
<div class="row match-height mb-2">
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fieldora-stat-label">Total Vendors</span>
                        <h3 class="fieldora-stat-value mt-50 mb-50 text-primary" style="font-weight: 700;" id="kpiVendors">0</h3>
                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">Active Suppliers</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i data-feather="users" style="width: 20px; height: 20px;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fieldora-stat-label">Total Purchased</span>
                        <h3 class="fieldora-stat-value mt-50 mb-50" style="color: #111c38; font-weight: 700;">
                            ৳ <span id="kpiPurchased">0.00</span>
                        </h3>
                        <span class="badge badge-light-secondary py-25 px-50 font-weight-bold">Excl. Cancelled</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i data-feather="shopping-bag" style="width: 20px; height: 20px;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-sm-0">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fieldora-stat-label">Total Paid</span>
                        <h3 class="fieldora-stat-value mt-50 mb-50 text-success" style="font-weight: 700;">
                            ৳ <span id="kpiPaid">0.00</span>
                        </h3>
                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Settled Amount</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i data-feather="check-circle" style="width: 20px; height: 20px;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fieldora-stat-label">Total Due</span>
                        <h3 class="fieldora-stat-value mt-50 mb-50 text-danger" style="font-weight: 700;">
                            ৳ <span id="kpiDue">0.00</span>
                        </h3>
                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Payable Balance</span>
                    </div>
                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i data-feather="alert-circle" style="width: 20px; height: 20px;"></i>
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
            <div class="col-md-3 col-12 form-group mb-1">
                <label class="small font-weight-bold">Branch</label>
                <select id="filter_branch_id" class="form-control select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-4 col-12 form-group mb-1">
                <label class="small font-weight-bold">Search Vendor / Company / Phone</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Type vendor name or phone...">
            </div>
            <div class="col-md-2 col-12 form-group mb-1">
                <button type="button" id="resetFilters" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <table id="branchVendorHistoryTable" class="table table-bordered table-hover w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Vendor</th>
                    <th>Company</th>
                    @if($isMainBranch)
                    <th>Branch Breakdown / Orders</th>
                    @else
                    <th class="text-center">Orders</th>
                    @endif
                    <th class="text-right">Total Purchased</th>
                    <th class="text-right">Total Paid</th>
                    <th class="text-right">Total Due</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var isMainBranch = @json($isMainBranch);
    var pdfBaseUrl = "{{ route('branch.purchase.vendor-history-pdf') }}";
    var searchTimer = null;

    var columns = [
        { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
        { data: 'vendor_info', orderable: false },
        { data: 'company', orderable: false }
    ];
    if (isMainBranch) {
        columns.push({ data: 'branch_summary', orderable: false, searchable: false });
    } else {
        columns.push({ data: 'total_orders', orderable: false, searchable: false, className: 'text-center' });
    }
    columns = columns.concat([
        { data: 'total_purchased', orderable: false, searchable: false, className: 'text-right text-nowrap' },
        { data: 'total_paid', orderable: false, searchable: false, className: 'text-right text-nowrap' },
        { data: 'total_due', orderable: false, searchable: false, className: 'text-right text-nowrap' },
        { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
    ]);

    var table = $('#branchVendorHistoryTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        pageLength: 25,
        ajax: {
            url: "{{ route('branch.purchase.vendor-history') }}",
            data: function(d) {
                d.search_text = $('#filter_search').val();
                if (isMainBranch) {
                    d.branch_id = $('#filter_branch_id').val();
                }
            }
        },
        columns: columns,
        drawCallback: function(settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiVendors').text(json.summary.vendors_count);
                $('#kpiPurchased').text(json.summary.total_purchased);
                $('#kpiPaid').text(json.summary.total_paid);
                $('#kpiDue').text(json.summary.total_due);
            }
        }
    });

    function syncPdfLink() {
        if (!isMainBranch) return;
        var bid = $('#filter_branch_id').val();
        $('#exportPdfBtn').attr('href', bid ? (pdfBaseUrl + '?branch_id=' + encodeURIComponent(bid)) : pdfBaseUrl);
    }

    $('#filter_branch_id').on('change', function() {
        syncPdfLink();
        table.ajax.reload();
    });

    $('#filter_search').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
    });

    $('#resetFilters').on('click', function() {
        $('#filter_search').val('');
        if (isMainBranch) {
            $('#filter_branch_id').val('').trigger('change.select2');
            syncPdfLink();
        }
        table.ajax.reload();
    });
});
</script>
@endpush
