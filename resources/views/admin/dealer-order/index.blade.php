@extends('layouts.admin')
@section('title', $pageTitle ?? 'Dealer Orders')

@section('breadcrumb')
<h2 class="content-header-title float-left mb-0">{{ $pageTitle ?? 'Dealer Orders' }}</h2>
<div class="breadcrumb-wrapper">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
        @if(!empty($fixedStatus))
            <li class="breadcrumb-item"><a href="{{ route('admin.dealer-order.index') }}">Dealer Orders</a></li>
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        @else
            <li class="breadcrumb-item active">Dealer Orders</li>
        @endif
    </ol>
</div>
@endsection

@section('content-header-right')
@include('admin.partials.show_deleted_button', ['route' => route('admin.dealer-order.trash'), 'permission' => 'dealer_order.deleted-list'])
@can('dealer_order.create')
                        <a href="{{ route('admin.dealer-order.create') }}" class="btn btn-primary shadow-sm font-weight-bold">
    <i data-feather="plus"></i> Create New Order
</a>
                        @endcan
@endsection

@section('content')



<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="row align-items-end mb-2">
            @if(empty($fixedStatus))
                <div class="col-xl-2 col-md-4 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">Order Number</label>
                    <input type="text" id="filterOrderNumber" class="form-control" style="height: 38px;" placeholder="Order #...">
                </div>
                <div class="col-xl-3 col-md-4 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">Dealer Phone / Name</label>
                    <input type="text" id="filterDealerSearch" class="form-control" style="height: 38px;" placeholder="Search phone, name, shop...">
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">Start Date</label>
                    <input type="date" id="filterStartDate" class="form-control" style="height: 38px;">
                </div>
                <div class="col-xl-2 col-md-6 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">End Date</label>
                    <input type="date" id="filterEndDate" class="form-control" style="height: 38px;">
                </div>
                <div class="col-xl-3 col-md-6 col-sm-12 mb-1">
                    <label class="small font-weight-bold mb-25">Status</label>
                    <select id="filterStatus" class="form-control" style="height: 38px;">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="confirm">Confirm</option>
                        <option value="intransit">Intransit</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            @else
                <div class="col-xl-3 col-md-6 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">Order Number</label>
                    <input type="text" id="filterOrderNumber" class="form-control" style="height: 38px;" placeholder="Order #...">
                </div>
                <div class="col-xl-3 col-md-6 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">Dealer Phone / Name</label>
                    <input type="text" id="filterDealerSearch" class="form-control" style="height: 38px;" placeholder="Search phone, name, shop...">
                </div>
                <div class="col-xl-3 col-md-6 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">Start Date</label>
                    <input type="date" id="filterStartDate" class="form-control" style="height: 38px;">
                </div>
                <div class="col-xl-3 col-md-6 col-sm-6 mb-1">
                    <label class="small font-weight-bold mb-25">End Date</label>
                    <input type="date" id="filterEndDate" class="form-control" style="height: 38px;">
                </div>
                <input type="hidden" id="filterStatus" value="{{ $fixedStatus }}">
            @endif

            <div class="col-12 d-flex justify-content-end align-items-center flex-wrap mt-50" style="gap: 8px;">
                <button type="button" id="filterBtn" class="btn btn-primary m-0">
                    <i data-feather="filter" class="mr-50"></i> Filter
                </button>
                <button type="button" id="resetBtn" class="btn btn-secondary m-0">
                    <i data-feather="rotate-ccw" class="mr-50"></i> Reset
                </button>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-success dropdown-toggle d-inline-flex align-items-center" style="height: 38px; border-radius: 6px; font-weight: 600; font-size: 13px; padding: 0 14px;" data-toggle="dropdown">
                        <i data-feather="download" class="mr-50"></i> Export
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="#" id="exportExcel"><i data-feather="file-text" class="mr-1"></i> Excel</a>
                        <a class="dropdown-item" href="#" id="exportPdf"><i data-feather="file" class="mr-1"></i> PDF</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped w-100" id="dealerOrderTable">
                <thead class="bg-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="16%">Order Info</th>
                        <th width="24%">Dealer</th>
                        <th width="16%">Financials</th>
                        <th width="16%">Status</th>
                        <th width="13%" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@include('admin.partials.image-preview-modal')
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const fixedStatus = @json($fixedStatus ?? '');

        let table = $('#dealerOrderTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ !empty($fixedStatus) ? route('admin.dealer-order.by-status', $fixedStatus) : route('admin.dealer-order.index') }}",
                data: function (d) {
                    d.order_number  = $('#filterOrderNumber').val();
                    d.dealer_search = $('#filterDealerSearch').val();
                    d.start_date    = $('#filterStartDate').val();
                    d.end_date      = $('#filterEndDate').val();
                    d.status       = fixedStatus || $('#filterStatus').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false },
                { data: 'order_info', name: 'order_number' },
                { data: 'dealer_name', name: 'dealer.name' },
                { data: 'totals', name: 'grand_total' },
                { data: 'status_badge', name: 'status', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' },
            ],
            drawCallback: function() {
                feather.replace();
                $('.updateStatusSelect').select2({ minimumResultsForSearch: Infinity });
            }
        });

        $('#filterBtn').click(function() { table.draw(); });
        $('#resetBtn').click(function() {
            $('#filterOrderNumber, #filterDealerSearch, #filterStartDate, #filterEndDate').val('');
            if (!fixedStatus) {
                $('#filterStatus').val('');
            }
            table.draw();
        });

        $(document).on('change', '.updateStatusSelect', function() {
            let orderId = $(this).data('order-id');
            let status = $(this).val();

            $.post("{{ route('admin.dealer-order.status') }}", {
                _token: '{{ csrf_token() }}',
                order_id: orderId,
                status: status
            }, function(res) {
                if(res.success) {
                    toastr.success(res.message);
                    table.draw();
                } else {
                    toastr.error(res.message);
                }
            }).fail(function(xhr) {
                toastr.error(xhr.responseJSON?.message || 'Error updating status');
                table.draw();
            });
        });

        $(document).on('click', '.deleteOrder', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: 'Move to trash?',
                text: "You can restore this later from Show Deleted Data.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!',
                customClass: {
                    confirmButton: 'btn btn-primary',
                    cancelButton: 'btn btn-outline-danger ml-1'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "/admin/dealer-order/" + id,
                        type: "DELETE",
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(data) {
                            table.draw();
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: data.message || data.success,
                                customClass: { confirmButton: 'btn btn-success' }
                            });
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Cannot delete',
                                text: xhr.responseJSON?.message || xhr.responseJSON?.error || 'Something went wrong!',
                                customClass: { confirmButton: 'btn btn-danger' }
                            });
                        }
                    });
                }
            });
        });

        $('#exportExcel').click(function(e) {
            e.preventDefault();
            let qs = $.param({
                order_number: $('#filterOrderNumber').val(),
                start_date: $('#filterStartDate').val(),
                end_date: $('#filterEndDate').val(),
                status: fixedStatus || $('#filterStatus').val(),
            });
            window.location.href = "{{ route('admin.dealer-order.export-list-excel') }}?" + qs;
        });

        $('#exportPdf').click(function(e) {
            e.preventDefault();
            let qs = $.param({
                order_number: $('#filterOrderNumber').val(),
                start_date: $('#filterStartDate').val(),
                end_date: $('#filterEndDate').val(),
                status: fixedStatus || $('#filterStatus').val(),
            });
            window.location.href = "{{ route('admin.dealer-order.export-list-pdf') }}?" + qs;
        });
    });
</script>
@endpush
