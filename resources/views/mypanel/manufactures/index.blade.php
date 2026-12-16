@extends('layouts.mypanel')
@section('title', 'Assigned Manufacture Orders')

@push('styles')
<style>
    .dealer-mfg-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }
    #dealerMfgTable th,
    #dealerMfgTable td {
        vertical-align: middle !important;
    }
    #dealerMfgTable th {
        white-space: nowrap !important;
    }
    .filter-stat-card {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .filter-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(17, 28, 56, 0.08) !important;
    }
    .filter-stat-card.active-filter {
        border: 2px solid #111c38 !important;
    }
    .img-zoom-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.72);
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }
    .img-zoom-backdrop.open { display: flex; }
    .img-zoom-box {
        background: #fff;
        border-radius: 10px;
        max-width: min(720px, 94vw);
        max-height: 92vh;
        padding: 12px;
        text-align: center;
    }
    .img-zoom-box img {
        max-width: 100%;
        max-height: 75vh;
        object-fit: contain;
        border-radius: 8px;
    }
    .img-zoom-box p { margin: 8px 0 0; font-weight: 600; }
</style>
@endpush

@section('content')
<!-- 4 Equal-Height Summary KPI Cards -->
<div class="row match-height mb-1">
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card active-filter mb-0 h-100" data-filter="">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-primary mb-25" id="kpiTotalOrders">{{ $totalOrders }}</h2>
                <p class="mb-0 font-weight-bold">Total Orders</p>
                <small class="text-muted"><span id="kpiDealersCount">{{ $dealersCount }}</span> Dealer(s)</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card mb-0 h-100" data-filter="pending">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-warning mb-25" id="kpiPendingOrders">{{ $pendingOrders }}</h2>
                <p class="mb-0 font-weight-bold">Pending</p>
                <small class="text-muted">Not received yet</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card mb-0 h-100" data-filter="partial">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-info mb-25" id="kpiPartialOrders">{{ $partialOrders }}</h2>
                <p class="mb-0 font-weight-bold">Partial</p>
                <small class="text-muted">Partially received</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card mb-0 h-100" data-filter="collected">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-success mb-25" id="kpiCollectedOrders">{{ $collectedOrders }}</h2>
                <p class="mb-0 font-weight-bold">Collected</p>
                <small class="text-muted">Completed &amp; collected</small>
            </div>
        </div>
    </div>
</div>

<!-- Dealer-Wise Assigned Manufacture Orders -->
<div class="card shadow-sm border-0">
    <div class="card-header border-bottom">
        <div>
            <h4 class="card-title mb-0">Assigned Manufacture Orders (Dealer-Wise)</h4>
            <small class="text-muted">Filter updates dealers &amp; counts in real time</small>
        </div>
    </div>

    <!-- Real-Time Responsive Filter Bar -->
    <div class="card-body border-bottom pt-2 pb-1">
        <div class="row">
            <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Search Dealer / Shop / Phone</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Type dealer name or phone...">
            </div>
            <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Order Status</label>
                <select id="statusFilter" class="form-control">
                    <option value="">All Dealers</option>
                    <option value="pending">Has Pending Orders</option>
                    <option value="partial">Has Partial Orders</option>
                    <option value="collected">Has Collected Orders</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-5 col-6 form-group mb-1">
                <label class="small font-weight-bold mb-25">From Date</label>
                <input type="date" id="filter_start_date" class="form-control">
            </div>
            <div class="col-lg-2 col-md-5 col-6 form-group mb-1">
                <label class="small font-weight-bold mb-25">To Date</label>
                <input type="date" id="filter_end_date" class="form-control">
            </div>
            <div class="col-lg-2 col-md-2 col-12 form-group mb-1 d-flex flex-column justify-content-end">
                <label class="small font-weight-bold mb-25 d-none d-md-block">&nbsp;</label>
                <button type="button" id="resetDealerMfgFilters" class="btn btn-outline-secondary btn-block d-inline-flex align-items-center justify-content-center text-nowrap" style="height: 38px;">
                    <i data-feather="rotate-ccw" style="width: 14px; height: 14px;" class="mr-50"></i> Reset
                </button>
            </div>
        </div>
    </div>
    <div class="card-body dealer-mfg-wrap pt-2">
        <table id="dealerMfgTable" class="table table-bordered table-hover w-100">
            <thead>
                <tr>
                    <th style="width: 45px;">#</th>
                    <th>Dealer</th>
                    <th class="text-center">Total Orders</th>
                    <th class="text-center">Pending</th>
                    <th class="text-center">Partial</th>
                    <th class="text-center">Collected</th>
                    <th class="text-center">Qty / Rec.</th>
                    <th class="text-right">Total Amount</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var searchTimer = null;

    var table = $('#dealerMfgTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('mypanel.manufactures.index') }}",
            data: function (d) {
                d.search_text = $('#filter_search').val();
                d.status = $('#statusFilter').val();
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
            { data: 'dealer_info', orderable: false },
            { data: 'total_orders_badge', orderable: false, searchable: false, className: 'text-center text-nowrap' },
            { data: 'pending_badge', orderable: false, searchable: false, className: 'text-center text-nowrap' },
            { data: 'partial_badge', orderable: false, searchable: false, className: 'text-center text-nowrap' },
            { data: 'collected_badge', orderable: false, searchable: false, className: 'text-center text-nowrap' },
            { data: 'qty_summary', orderable: false, searchable: false, className: 'text-center text-nowrap' },
            { data: 'total_amount_formatted', orderable: false, searchable: false, className: 'text-right text-nowrap' },
            { data: 'action', orderable: false, searchable: false, className: 'text-right text-nowrap' }
        ],
        drawCallback: function (settings) {
            if (window.feather) feather.replace({ width: 14, height: 14 });
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiTotalOrders').text(json.summary.total_orders);
                $('#kpiDealersCount').text(json.summary.dealers_count);
                $('#kpiPendingOrders').text(json.summary.pending_orders);
                $('#kpiPartialOrders').text(json.summary.partial_orders);
                $('#kpiCollectedOrders').text(json.summary.collected_orders);
            }
        }
    });

    $('#filter_search').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { table.ajax.reload(); }, 280);
    });

    $('#statusFilter').on('change', function () {
        var val = $(this).val();
        $('.filter-stat-card').removeClass('active-filter');
        $('.filter-stat-card[data-filter="' + val + '"]').addClass('active-filter');
        table.ajax.reload();
    });

    $('#filter_start_date, #filter_end_date').on('change', function () {
        table.ajax.reload();
    });

    $('.filter-stat-card').on('click', function () {
        $('#statusFilter').val($(this).data('filter')).trigger('change');
    });

    $('#resetDealerMfgFilters').on('click', function () {
        $('#filter_search, #filter_start_date, #filter_end_date').val('');
        $('#statusFilter').val('').trigger('change');
    });

    // Dealer avatar zoom support
    $(document).on('click', '.img-preview-trigger', function () {
        $('#imgZoomTitle').text($(this).data('preview-title') || 'Dealer Photo');
        $('#imgZoomPhoto').attr('src', $(this).data('preview-url'));
        $('#imgZoom').addClass('open');
    });
    $('#imgZoom').on('click', function (e) {
        if (e.target === this || $(e.target).is('[data-close-zoom]')) {
            $(this).removeClass('open');
        }
    });
});
</script>
<div id="imgZoom" class="img-zoom-backdrop">
    <div class="img-zoom-box">
        <img id="imgZoomPhoto" src="" alt="">
        <p id="imgZoomTitle"></p>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-1" data-close-zoom>Close</button>
    </div>
</div>
@endpush
