@extends('layouts.mypanel')
@section('title', 'Manufacture Orders')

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
    #mfgTable th {
        white-space: nowrap !important;
    }
    #mfgTable td.col-idx { width: 42px; text-align: center; }
    #mfgTable td.col-date,
    #mfgTable td.col-invoice,
    #mfgTable td.col-part,
    #mfgTable td.col-qty,
    #mfgTable td.col-received,
    #mfgTable td.col-total,
    #mfgTable td.col-status {
        white-space: nowrap !important;
    }
    #mfgTable td.col-product {
        white-space: normal !important;
        word-break: break-word;
        min-width: 180px;
        line-height: 1.35;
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
    #mfgTable .btn-mfg-print::before {
        content: none !important;
        display: none !important;
    }
    #mfgTable .btn-mfg-print i,
    #mfgTable .btn-mfg-print svg {
        width: 13px !important;
        height: 13px !important;
        stroke: #2c4764 !important;
        color: #2c4764 !important;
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
<div class="row mb-2">
    <div class="col-md-4">
        <div class="card text-center border shadow-none filter-stat-card cursor-pointer" data-filter="" style="cursor:pointer;">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-primary mb-0">{{ $totalOrders }}</h2>
                <p class="mb-0">Total Orders</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center border shadow-none filter-stat-card cursor-pointer" data-filter="pending" style="cursor:pointer;">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-warning mb-0">{{ $pendingOrders }}</h2>
                <p class="mb-0">Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center border shadow-none filter-stat-card cursor-pointer" data-filter="collected" style="cursor:pointer;">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-success mb-0">{{ $collectedOrders }}</h2>
                <p class="mb-0">Collected</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0">Assigned Manufacture Orders</h4>
        <select id="statusFilter" class="form-control form-control-sm" style="max-width:180px;">
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="collected">Collected</option>
        </select>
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
    var table = $('#mfgTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('mypanel.manufactures.index') }}",
            data: function (d) { d.status = $('#statusFilter').val(); }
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
            {data: 'manufacture_qty', name: 'manufacture_qty', searchable: false, className: 'col-qty'},
            {data: 'received_qty', name: 'received_qty', searchable: false, className: 'col-received'},
            {data: 'total_price', name: 'grand_total', searchable: false, className: 'col-total'},
            {data: 'collection_status', orderable: false, searchable: false, className: 'col-status'},
            {data: 'action', orderable: false, searchable: false, className: 'col-action'},
        ],
        drawCallback: function () { if (window.feather) feather.replace({width:14,height:14}); }
    });

    $('#statusFilter').on('change', function () { table.draw(); });
    $('.filter-stat-card').on('click', function () {
        $('#statusFilter').val($(this).data('filter')).trigger('change');
    });

    $(document).on('click', '.btn-zoom-img', function () {
        $('#imgZoomTitle').text($(this).data('title') || '');
        $('#imgZoomPhoto').attr('src', $(this).data('img'));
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
