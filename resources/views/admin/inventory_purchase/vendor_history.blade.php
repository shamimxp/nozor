@extends('layouts.admin')
@section('title', 'Vendor Inventory Purchase History')
@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom p-1 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <h4 class="card-title mb-0">Vendor History &amp; Due Summary (Branch-Wise)</h4>
                <a href="{{ route('admin.inventory-purchase.vendor-history-pdf') }}" id="exportPdfBtn" class="btn btn-primary btn-sm">
                    <i data-feather="file-text"></i> Export PDF
                </a>
            </div>
            <div class="card-body pt-2">
                <!-- Filter Bar -->
                <div class="border rounded p-1 mb-2">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group mb-1">
                            <label class="small font-weight-bold">Branch</label>
                            <select id="filterBranch" class="form-control select2">
                                <option value="">All Branches</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group mb-1">
                            <label class="small font-weight-bold">Search Vendor / Company / Phone</label>
                            <input type="text" id="filterSearch" class="form-control" placeholder="Type vendor name or phone...">
                        </div>
                        <div class="col-md-2 form-group mb-1">
                            <button type="button" id="resetVendorFilter" class="btn btn-outline-secondary btn-block">Reset</button>
                        </div>
                    </div>
                </div>

                <!-- Summary KPI Cards (FieldOra stat-card style) -->
                <div class="row match-height mb-2">
                    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
                        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border">
                            <div class="card-body py-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fieldora-stat-label">Total Vendors</span>
                                        <h3 class="fieldora-stat-value mt-50 mb-25 text-primary" style="font-weight: 700;" id="kpiVendors">0</h3>
                                        <span class="badge badge-light-primary py-25 px-50 font-weight-bold">Active Suppliers</span>
                                    </div>
                                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(115, 103, 240, 0.12); color: #7367f0; width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                        <i data-feather="users" style="width: 18px; height: 18px;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-xl-0">
                        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border">
                            <div class="card-body py-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fieldora-stat-label">Total Purchased</span>
                                        <h3 class="fieldora-stat-value mt-50 mb-25" style="color: #111c38; font-weight: 700;">
                                            ৳ <span id="kpiPurchased">0.00</span>
                                        </h3>
                                        <span class="badge badge-light-secondary py-25 px-50 font-weight-bold">Excl. Cancelled</span>
                                    </div>
                                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38; width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                        <i data-feather="shopping-bag" style="width: 18px; height: 18px;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 col-12 mb-1 mb-sm-0">
                        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border">
                            <div class="card-body py-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fieldora-stat-label">Total Paid</span>
                                        <h3 class="fieldora-stat-value mt-50 mb-25 text-success" style="font-weight: 700;">
                                            ৳ <span id="kpiPaid">0.00</span>
                                        </h3>
                                        <span class="badge badge-light-success py-25 px-50 font-weight-bold">Settled Amount</span>
                                    </div>
                                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(40, 199, 111, 0.12); color: #28c76f; width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                        <i data-feather="check-circle" style="width: 18px; height: 18px;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-sm-6 col-12">
                        <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border">
                            <div class="card-body py-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="fieldora-stat-label">Total Due</span>
                                        <h3 class="fieldora-stat-value mt-50 mb-25 text-danger" style="font-weight: 700;">
                                            ৳ <span id="kpiDue">0.00</span>
                                        </h3>
                                        <span class="badge badge-light-danger py-25 px-50 font-weight-bold">Payable Balance</span>
                                    </div>
                                    <div class="fieldora-stat-icon-wrapper" style="background: rgba(234, 84, 85, 0.12); color: #ea5455; width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                        <i data-feather="alert-circle" style="width: 18px; height: 18px;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="vendorHistoryTable" class="table table-bordered table-striped w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Vendor Name</th>
                                <th>Company</th>
                                <th>Branch Summary</th>
                                <th>Total Purchased</th>
                                <th>Total Paid</th>
                                <th>Total Due</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        var pdfBaseUrl = "{{ route('admin.inventory-purchase.vendor-history-pdf') }}";
        var searchTimer = null;

        var table = $('#vendorHistoryTable').DataTable({
            processing: true,
            serverSide: true,
            searching: false,
            ajax: {
                url: "{{ route('admin.inventory-purchase.vendor-history') }}",
                data: function (d) {
                    d.branch_id = $('#filterBranch').val();
                    d.search_text = $('#filterSearch').val();
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                {data: 'name', name: 'name', orderable: false},
                {data: 'company', name: 'company', orderable: false},
                {data: 'branch_summary', name: 'branch_summary', orderable: false, searchable: false},
                {data: 'total_purchased', name: 'total_purchased', orderable: false, searchable: false},
                {data: 'total_paid', name: 'total_paid', orderable: false, searchable: false},
                {data: 'total_due', name: 'total_due', orderable: false, searchable: false}
            ],
            drawCallback: function(settings) {
                if (window.feather) {
                    feather.replace({ width: 14, height: 14 });
                }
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
            var bid = $('#filterBranch').val();
            $('#exportPdfBtn').attr('href', bid ? (pdfBaseUrl + '?branch_id=' + encodeURIComponent(bid)) : pdfBaseUrl);
        }

        $('#filterBranch').on('change', function() {
            syncPdfLink();
            table.ajax.reload();
        });

        $('#filterSearch').on('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() { table.ajax.reload(); }, 280);
        });

        $('#resetVendorFilter').on('click', function() {
            $('#filterSearch').val('');
            $('#filterBranch').val('').trigger('change.select2');
            syncPdfLink();
            table.ajax.reload();
        });
    });
</script>
@endpush
