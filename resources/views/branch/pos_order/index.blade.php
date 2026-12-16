@extends('layouts.branch')
@section('title', !empty($dueOnly) ? 'Branch POS Due List' : 'Branch POS Order List')
@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom p-1">
                <div class="d-flex justify-content-between align-items-center w-100 flex-wrap" style="gap: 8px;">
                    <h4 class="card-title mb-0">{{ !empty($dueOnly) ? 'Branch POS Due List' : 'Branch POS Order List' }}</h4>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <a href="{{ route('branch.pos-order.export-list-excel', !empty($dueOnly) ? ['due_only' => 1] : []) }}" class="btn btn-success btn-sm" id="exportExcelBtn">
                            <i data-feather="file-text" class="mr-25"></i> Excel
                        </a>
                        <a href="{{ route('branch.pos-order.export-list-pdf', !empty($dueOnly) ? ['due_only' => 1] : []) }}" class="btn btn-danger btn-sm" id="exportPdfBtn">
                            <i data-feather="file" class="mr-25"></i> PDF
                        </a>
                        @if(auth('branch')->user()->can('pos_order.create'))
                        <a href="{{ route('branch.pos') }}" target="_blank" class="btn btn-primary btn-sm">
                            <i data-feather="shopping-cart" class="mr-25"></i> Go to POS
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Exact Admin POS Order Filter Section -->
            <div class="card-body border-bottom pt-2 pb-2">
                <form id="filterForm">
                    <div class="row align-items-end">
                        <div class="col-md-2 form-group mb-1">
                            <label class="small font-weight-bold">Order Number</label>
                            <input type="text" name="order_number" id="order_number" class="form-control" placeholder="Search Order No">
                        </div>
                        <div class="col-md-3 form-group mb-1">
                            <label class="small font-weight-bold">Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control">
                        </div>
                        <div class="col-md-3 form-group mb-1">
                            <label class="small font-weight-bold">End Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control">
                        </div>
                        <div class="col-md-2 form-group mb-1">
                            <label class="small font-weight-bold">Status</label>
                            <select name="status" id="status" class="form-control select2">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-1 d-flex" style="gap: 6px;">
                            <button type="button" id="filterBtn" class="btn btn-primary flex-fill" title="Filter"><i data-feather="filter"></i></button>
                            <button type="button" id="resetBtn" class="btn btn-outline-secondary flex-fill" title="Reset"><i data-feather="refresh-cw"></i></button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-body table-responsive pt-2">
                <table id="branchPosOrdersTable" class="table table-bordered table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Payable</th>
                            <th>Paid</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var dueOnly = {{ !empty($dueOnly) ? 1 : 0 }};

    function updateExportLinks() {
        var params = $.param({
            due_only: dueOnly ? 1 : '',
            order_number: $('#order_number').val(),
            start_date: $('#start_date').val(),
            end_date: $('#end_date').val(),
            status: $('#status').val()
        });
        $('#exportExcelBtn').attr('href', "{{ route('branch.pos-order.export-list-excel') }}?" + params);
        $('#exportPdfBtn').attr('href', "{{ route('branch.pos-order.export-list-pdf') }}?" + params);
    }

    var table = $('#branchPosOrdersTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 15,
        ajax: {
            url: "{{ !empty($dueOnly) ? route('branch.pos-order.due-list') : route('branch.pos-order.index') }}",
            data: function(d) {
                d.order_number = $('#order_number').val();
                d.start_date = $('#start_date').val();
                d.end_date = $('#end_date').val();
                d.status = $('#status').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'order_number', name: 'order_number' },
            { data: 'order_date', name: 'order_date' },
            { data: 'customer_name', orderable: false },
            { data: 'payable_amount', name: 'payable_amount', searchable: false },
            { data: 'paid_amount', name: 'paid_amount', searchable: false },
            { data: 'due_amount', name: 'due_amount', searchable: false },
            { data: 'status_badge', name: 'order_status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });

    $('#filterBtn').on('click', function() {
        updateExportLinks();
        table.ajax.reload();
    });

    $('#order_number').on('keyup', function(e) {
        if (e.key === 'Enter') {
            updateExportLinks();
            table.ajax.reload();
        }
    });

    $('#start_date, #end_date, #status').on('change', function() {
        updateExportLinks();
        table.ajax.reload();
    });

    $('#resetBtn').on('click', function() {
        $('#order_number, #start_date, #end_date').val('');
        $('#status').val('').trigger('change.select2');
        updateExportLinks();
        table.ajax.reload();
    });

    // Direct Print from Order List without opening a new tab
    $(document).on('click', '.btn-direct-print', function() {
        var $btn = $(this);
        var url = $btn.data('url');
        if (!url || $btn.prop('disabled')) {
            return;
        }

        var originalHtml = $btn.html();
        $btn.prop('disabled', true).text('Printing...');

        var restoreBtn = function() {
            $btn.prop('disabled', false).html(originalHtml);
        };

        var fallbackTimer = setTimeout(restoreBtn, 10000);

        $('#branch_order_print_iframe').remove();
        var iframe = document.createElement('iframe');
        iframe.id = 'branch_order_print_iframe';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        iframe.style.visibility = 'hidden';

        iframe.onload = function() {
            clearTimeout(fallbackTimer);
            setTimeout(function() {
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (e) {
                    window.open(url + '?print=1', '_blank');
                } finally {
                    restoreBtn();
                }
            }, 300);
        };

        iframe.onerror = function() {
            clearTimeout(fallbackTimer);
            restoreBtn();
            window.open(url + '?print=1', '_blank');
        };

        iframe.src = url;
        document.body.appendChild(iframe);
    });
});
</script>
@endpush
