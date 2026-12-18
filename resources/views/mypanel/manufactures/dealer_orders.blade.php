@extends('layouts.mypanel')
@section('title', ($dealer ? $dealer->name : 'General / Stock') . ' — Manufacture Orders')

@push('styles')
<style>
    .mfg-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }
    #mfgTable {
        width: 100% !important;
        min-width: 1080px;
        margin-bottom: 0 !important;
    }
    #mfgTable th,
    #mfgTable td {
        vertical-align: middle !important;
        overflow: visible !important;
        text-overflow: unset !important;
    }
    #mfgTable th { white-space: nowrap !important; }
    #mfgTable td.col-idx { width: 42px; text-align: center; }
    #mfgTable td.col-date,
    #mfgTable td.col-invoice,
    #mfgTable td.col-part,
    #mfgTable td.col-qty,
    #mfgTable td.col-received,
    #mfgTable td.col-total,
    #mfgTable td.col-status { white-space: nowrap !important; }
    #mfgTable td.col-product {
        white-space: normal !important;
        word-break: break-word;
        min-width: 180px;
        line-height: 1.35;
    }
    #mfgTable td.col-body-status {
        min-width: 210px;
        white-space: normal !important;
        line-height: 1.35;
    }
    .body-status-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #94a3b8;
        border-radius: 8px;
        padding: 7px 10px;
        text-align: left;
    }
    .body-status-waiting { border-left-color: #ea5455; background: #fff8f8; }
    .body-status-partial { border-left-color: #00cfe8; background: #f4fcfe; }
    .body-status-completed { border-left-color: #28c76f; background: #f3fcf7; }
    .body-status-direct { border-left-color: #64748b; background: #f8fafc; }
    .body-status-label {
        font-size: 10.5px;
        font-weight: 800 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #000000 !important;
        margin-bottom: 3px;
    }
    .body-worker-name {
        font-size: 13.5px;
        font-weight: 800 !important;
        color: #000000 !important;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .body-worker-name strong {
        font-weight: 800 !important;
        color: #000000 !important;
    }
    .body-worker-phone,
    .body-worker-phone a {
        font-size: 12.5px;
        font-weight: 700 !important;
        color: #000000 !important;
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
    }
    .body-status-box .text-muted {
        color: #000000 !important;
        font-weight: 700 !important;
    }
    .body-progress-track {
        width: 100%;
        height: 6px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin: 6px 0 4px;
    }
    .body-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.25s ease;
    }
    #mfgTable td.col-image {
        width: 112px;
        min-width: 112px;
        padding: 8px !important;
    }
    #mfgTable td.col-action,
    #mfgTable th.col-action {
        width: 190px;
        min-width: 190px;
        white-space: nowrap !important;
        text-align: center;
    }
    .btn-zoom-img {
        border: 1px solid #e2e8f0;
        background: #fff;
        padding: 4px;
        border-radius: 8px;
        cursor: zoom-in;
        line-height: 0;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .btn-zoom-img img {
        width: 100%;
        height: 84px;
        object-fit: contain;
        border-radius: 6px;
        display: block;
        background: #fff;
    }
    .mfg-actions {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }
    .mfg-actions .btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 32px !important;
        padding: 0 10px !important;
        border-radius: 6px !important;
        white-space: nowrap !important;
        line-height: 1 !important;
        box-shadow: none !important;
        margin: 0 !important;
    }
    #mfgTable .btn-mfg-print {
        background: #ffffff !important;
        border: 1px solid #c8d7e6 !important;
        color: #2c4764 !important;
        font-weight: 600 !important;
    }
    #mfgTable .btn-mfg-print:hover {
        background: #eef3f8 !important;
        border-color: #b0c7de !important;
        color: #1a324b !important;
    }
    #mfgTable .btn-mfg-print::after {
        content: "Print" !important;
        display: inline !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        margin-left: 5px !important;
        letter-spacing: 0.1px;
    }
    #mfgTable .btn-mfg-print::before { content: none !important; display: none !important; }
    #mfgTable .btn-mfg-print i,
    #mfgTable .btn-mfg-print svg {
        width: 13px !important;
        height: 13px !important;
        stroke: #2c4764 !important;
        color: #2c4764 !important;
    }
    .filter-stat-card {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .filter-stat-card:hover { transform: translateY(-2px); }
    .filter-stat-card.active-filter { border: 2px solid #111c38 !important; }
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
        max-width: min(920px, 94vw);
        max-height: 92vh;
        padding: 12px;
        text-align: center;
    }
    .img-zoom-box img {
        max-width: 100%;
        max-height: 78vh;
        object-fit: contain;
    }
    .img-zoom-box p { margin: 8px 0 0; font-weight: 600; }
</style>
@endpush

@section('content')
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show mb-2" role="alert">
    <div class="alert-body">{{ session('error') }}</div>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
</div>
@endif
<!-- Dealer Header Card -->
<div class="card shadow-sm border-0 mb-2">
    <div class="card-body py-1 d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
        <div class="d-flex align-items-center" style="gap: 12px;">
            @if($dealer)
                {!! $dealer->avatarHtml(52, true) !!}
            @else
                <div style="width:52px;height:52px;min-width:52px;border-radius:50%;background:#eef2f7;border:1px solid #cbd5e1;color:#111c38;font-weight:700;font-size:15px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">GS</div>
            @endif
            <div>
                <h4 class="mb-25 font-weight-bold" style="color: #111c38;">
                    {{ $dealer ? $dealer->name : 'General / Stock Orders' }}
                    @if(!empty($invoiceKey))
                        @if($isDirectInvoice)
                            <span class="badge badge-light-secondary ml-50" style="font-size: 0.85rem; vertical-align: middle;">Direct / Without Invoice</span>
                        @else
                            <span class="badge badge-light-primary ml-50" style="font-size: 0.85rem; vertical-align: middle;">Invoice: {{ $dealerOrder?->order_number ?? $invoiceKey }}</span>
                        @endif
                    @endif
                </h4>
                <div class="text-muted small">
                    @if($dealer)
                        @if($dealer->shop_name) <strong>{{ $dealer->shop_name }}</strong> @endif
                        @if($dealer->phone) &bull; {{ $dealer->phone }} @endif
                        @if($dealer->address) &bull; {{ $dealer->address }} @endif
                    @else
                        Orders not linked to a specific dealer
                    @endif
                    @if($dealerOrder && $dealerOrder->order_date)
                        &bull; Order Date: <strong>{{ $dealerOrder->order_date->format('d M Y') }}</strong>
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <a href="{{ route('mypanel.manufactures.dealer', $dealerKey) }}" class="btn btn-outline-secondary btn-sm">
                <i data-feather="arrow-left" style="width:14px;height:14px;" class="mr-25"></i> Back to Invoices
            </a>
        </div>
    </div>
</div>

<!-- 4 Equal-Height Dealer-Scoped KPI Cards -->
<div class="row match-height mb-1">
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card active-filter mb-0 h-100" data-filter="">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-primary mb-25" id="kpiTotalOrders">{{ $totalOrders }}</h2>
                <p class="mb-0 font-weight-bold">Total Orders</p>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card mb-0 h-100" data-filter="pending">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-warning mb-25" id="kpiPendingOrders">{{ $pendingOrders }}</h2>
                <p class="mb-0 font-weight-bold">Pending</p>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card mb-0 h-100" data-filter="partial">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-info mb-25" id="kpiPartialOrders">{{ $partialOrders }}</h2>
                <p class="mb-0 font-weight-bold">Partial</p>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center shadow-sm border filter-stat-card mb-0 h-100" data-filter="collected">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-success mb-25" id="kpiCollectedOrders">{{ $collectedOrders }}</h2>
                <p class="mb-0 font-weight-bold">Collected</p>
            </div>
        </div>
    </div>
</div>

<!-- Dealer's Manufacture Orders Table -->
<div class="card shadow-sm border-0">
    <div class="card-header border-bottom">
        <div>
            <h4 class="card-title mb-0">
                Manufacture Orders —
                @if(!empty($invoiceKey))
                    {{ $isDirectInvoice ? 'Direct / Without Invoice' : ($dealerOrder?->order_number ?? $invoiceKey) }}
                @else
                    {{ $dealer ? $dealer->name : 'General / Stock' }}
                @endif
            </h4>
            <small class="text-muted">Filter updates manufacture orders in real time</small>
        </div>
    </div>

    <!-- Real-Time Responsive Filter Bar -->
    <div class="card-body border-bottom pt-2 pb-1">
        <div class="row">
            <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Search Invoice / Product</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Type invoice # or product...">
            </div>
            <div class="col-lg-2 col-md-6 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Status</label>
                <select id="statusFilter" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="partial">Partial</option>
                    <option value="collected">Collected</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Part Type</label>
                <select id="filter_part_type" class="form-control">
                    <option value="">All Parts</option>
                    <option value="body">Body Part</option>
                    <option value="finishing">Finishing Part</option>
                    <option value="both">Both</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 col-6 form-group mb-1">
                <label class="small font-weight-bold mb-25">From Date</label>
                <input type="date" id="filter_start_date" class="form-control">
            </div>
            <div class="col-lg-2 col-md-4 col-6 form-group mb-1">
                <label class="small font-weight-bold mb-25">To Date</label>
                <input type="date" id="filter_end_date" class="form-control">
            </div>
            <div class="col-lg-1 col-md-12 col-12 form-group mb-1 d-flex flex-column justify-content-end">
                <label class="small font-weight-bold mb-25 d-none d-lg-block">&nbsp;</label>
                <button type="button" id="resetOrderFilters" class="btn btn-outline-secondary btn-block d-inline-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filters">
                    <i data-feather="rotate-ccw" style="width: 14px; height: 14px;"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="card-body mfg-table-wrap pt-2">
        <table id="mfgTable" class="table table-bordered table-striped w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Invoice</th>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Part</th>
                    <th>Body Status</th>
                    <th>Qty</th>
                    <th>Received</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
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

    var table = $('#mfgTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('mypanel.manufactures.dealer.orders', $dealerKey) }}",
            data: function (d) {
                @if(!empty($invoiceKey))
                d.invoice = @json($invoiceKey);
                @endif
                d.search_text = $('#filter_search').val();
                d.status = $('#statusFilter').val();
                d.part_type = $('#filter_part_type').val();
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
            }
        },
        autoWidth: false,
        responsive: false,
        columns: [
            {data: 'DT_RowIndex', orderable: false, searchable: false, className: 'col-idx'},
            {data: 'date', name: 'created_at', searchable: false, className: 'col-date'},
            {data: 'invoice_no', name: 'invoice_no', className: 'col-invoice'},
            {data: 'manufacture_image', orderable: false, searchable: false, className: 'col-image text-center'},
            {data: 'product', orderable: false, searchable: false, className: 'col-product'},
            {data: 'part_type', orderable: false, searchable: false, className: 'col-part'},
            {data: 'body_status', orderable: false, searchable: false, className: 'col-body-status'},
            {data: 'manufacture_qty', name: 'manufacture_qty', searchable: false, className: 'col-qty'},
            {data: 'received_qty', name: 'received_qty', searchable: false, className: 'col-received'},
            {data: 'total_price', name: 'grand_total', searchable: false, className: 'col-total'},
            {data: 'collection_status', orderable: false, searchable: false, className: 'col-status'},
            {data: 'action', orderable: false, searchable: false, className: 'col-action'},
        ],
        drawCallback: function (settings) {
            if (window.feather) feather.replace({width:14,height:14});
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiTotalOrders').text(json.summary.total_orders);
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

    $('#filter_part_type, #filter_start_date, #filter_end_date').on('change', function () {
        table.ajax.reload();
    });

    $('.filter-stat-card').on('click', function () {
        $('#statusFilter').val($(this).data('filter')).trigger('change');
    });

    $('#resetOrderFilters').on('click', function () {
        $('#filter_search, #filter_part_type, #filter_start_date, #filter_end_date').val('');
        $('#statusFilter').val('').trigger('change');
    });

    $(document).on('click', '.btn-zoom-img', function () {
        $('#imgZoomTitle').text($(this).data('title') || '');
        $('#imgZoomPhoto').attr('src', $(this).data('img'));
        $('#imgZoom').addClass('open');
    });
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
