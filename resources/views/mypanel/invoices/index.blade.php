@extends('layouts.mypanel')
@section('title', 'Invoices')

@push('styles')
<style>
    .inv-table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }
    #invoiceTable {
        width: 100% !important;
        min-width: 980px;
        margin-bottom: 0 !important;
    }
    #invoiceTable th,
    #invoiceTable td {
        vertical-align: middle !important;
        overflow: visible !important;
        text-overflow: unset !important;
    }
    #invoiceTable th { white-space: nowrap !important; }
    #invoiceTable td.col-idx { width: 42px; text-align: center; }
    #invoiceTable td.col-date,
    #invoiceTable td.col-invoice,
    #invoiceTable td.col-part,
    #invoiceTable td.col-money,
    #invoiceTable td.col-status {
        white-space: nowrap !important;
    }
    #invoiceTable td.col-product {
        white-space: normal !important;
        word-break: break-word;
        min-width: 180px;
        line-height: 1.35;
    }
    #invoiceTable td.col-image {
        width: 112px;
        min-width: 112px;
        padding: 8px !important;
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
    @media (max-width: 767.98px) {
        .inv-stat-row > [class*="col-"] { margin-bottom: 0.75rem; }
    }
</style>
@endpush

@section('content')
<div class="row mb-2 inv-stat-row">
    <div class="col-md-3">
        <div class="card text-center border shadow-none">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-info mb-0">৳{{ number_format($totalAmount, 2) }}</h2>
                <p class="mb-0">Total Billed</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border shadow-none">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-success mb-0">৳{{ number_format($totalPaid, 2) }}</h2>
                <p class="mb-0">Total Paid</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border shadow-none">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-danger mb-0">৳{{ number_format($totalDue, 2) }}</h2>
                <p class="mb-0">Due</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center border shadow-none">
            <div class="card-body py-2">
                <h2 class="font-weight-bolder text-primary mb-0">{{ $payoutCount }}</h2>
                <p class="mb-0">Payout Records</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0">Invoice / Payment List</h4>
        <a href="{{ route('mypanel.payments.index') }}" class="btn btn-sm btn-outline-primary">Payment History</a>
    </div>
    <div class="card-body inv-table-wrap pt-2">
        <table id="invoiceTable" class="table table-bordered table-striped w-100">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Invoice</th>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Part</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Due</th>
                    <th>Status</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#invoiceTable').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        responsive: false,
        ajax: "{{ route('mypanel.invoices.index') }}",
        columns: [
            {data: 'DT_RowIndex', orderable: false, searchable: false, className: 'col-idx'},
            {data: 'date', className: 'col-date'},
            {data: 'invoice_no', className: 'col-invoice'},
            {data: 'manufacture_image', orderable: false, searchable: false, className: 'col-image text-center'},
            {data: 'product', className: 'col-product'},
            {data: 'part_type', className: 'col-part'},
            {data: 'total_amount', className: 'col-money'},
            {data: 'paid_amount', className: 'col-money'},
            {data: 'due_amount', className: 'col-money'},
            {data: 'status', className: 'col-status'},
        ],
        drawCallback: function () { if (window.feather) feather.replace({width:14,height:14}); }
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
