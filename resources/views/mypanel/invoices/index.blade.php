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
<div class="row match-height mb-1 inv-stat-row">
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center border shadow-sm mb-0 h-100">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-info mb-25" id="kpiTotalBilled">৳{{ number_format($totalAmount, 2) }}</h2>
                <p class="mb-0 font-weight-bold">Total Billed</p>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center border shadow-sm mb-0 h-100">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-success mb-25" id="kpiTotalPaid">৳{{ number_format($totalPaid, 2) }}</h2>
                <p class="mb-0 font-weight-bold">Total Paid</p>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center border shadow-sm mb-0 h-100">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-danger mb-25" id="kpiTotalDue">৳{{ number_format($totalDue, 2) }}</h2>
                <p class="mb-0 font-weight-bold">Due</p>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 mb-1">
        <div class="card fieldora-stat-card text-center border shadow-sm mb-0 h-100">
            <div class="card-body py-1">
                <h2 class="font-weight-bolder text-primary mb-25">{{ $payoutCount }}</h2>
                <p class="mb-0 font-weight-bold">Payout Records</p>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div>
            <h4 class="card-title mb-0">Invoice / Payment List</h4>
            <small class="text-muted">Filter updates table &amp; totals in real time</small>
        </div>
        <a href="{{ route('mypanel.payments.index') }}" class="btn btn-sm btn-outline-primary">Payment History</a>
    </div>

    <!-- Real-Time Responsive Filter Bar -->
    <div class="card-body border-bottom pt-2 pb-1">
        <div class="row">
            <div class="col-lg-3 col-md-6 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Search Invoice / Product</label>
                <input type="text" id="filter_search" class="form-control" placeholder="Type invoice # or product...">
            </div>
            <div class="col-lg-2 col-md-6 col-12 form-group mb-1">
                <label class="small font-weight-bold mb-25">Payment Status</label>
                <select id="filter_status" class="form-control">
                    <option value="">All Status</option>
                    <option value="paid">Paid</option>
                    <option value="partially_paid">Partially Paid</option>
                    <option value="pending">Pending</option>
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
                <button type="button" id="resetInvoiceFilters" class="btn btn-outline-secondary btn-block d-inline-flex align-items-center justify-content-center text-nowrap" style="height: 38px;" title="Reset Filters">
                    <i data-feather="rotate-ccw" style="width: 14px; height: 14px;"></i>
                </button>
            </div>
        </div>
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
    var searchTimer = null;

    function fmtTaka(n) {
        return '৳' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    var table = $('#invoiceTable').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        autoWidth: false,
        responsive: false,
        ajax: {
            url: "{{ route('mypanel.invoices.index') }}",
            data: function (d) {
                d.search_text = $('#filter_search').val();
                d.status = $('#filter_status').val();
                d.part_type = $('#filter_part_type').val();
                d.start_date = $('#filter_start_date').val();
                d.end_date = $('#filter_end_date').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', orderable: false, searchable: false, className: 'col-idx'},
            {data: 'date', name: 'date', className: 'col-date'},
            {data: 'invoice_no', orderable: false, className: 'col-invoice'},
            {data: 'manufacture_image', orderable: false, searchable: false, className: 'col-image text-center'},
            {data: 'product', orderable: false, className: 'col-product'},
            {data: 'part_type', orderable: false, className: 'col-part'},
            {data: 'total_amount', name: 'total_amount', className: 'col-money'},
            {data: 'paid_amount', name: 'paid_amount', className: 'col-money'},
            {data: 'due_amount', name: 'due_amount', className: 'col-money'},
            {data: 'status', name: 'status', className: 'col-status'},
        ],
        drawCallback: function (settings) {
            if (window.feather) feather.replace({width:14,height:14});
            var json = settings.json;
            if (json && json.summary) {
                $('#kpiTotalBilled').text(fmtTaka(json.summary.total_billed));
                $('#kpiTotalPaid').text(fmtTaka(json.summary.total_paid));
                $('#kpiTotalDue').text(fmtTaka(json.summary.total_due));
            }
        }
    });

    // Real-time debounced search
    $('#filter_search').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            table.ajax.reload();
        }, 280);
    });

    // Instant real-time reload on select/date changes
    $('#filter_status, #filter_part_type, #filter_start_date, #filter_end_date').on('change', function () {
        table.ajax.reload();
    });

    $('#resetInvoiceFilters').on('click', function () {
        $('#filter_search, #filter_start_date, #filter_end_date').val('');
        $('#filter_status, #filter_part_type').val('');
        table.ajax.reload();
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
