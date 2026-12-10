@extends('layouts.admin')
@section('title', 'Dealer Order Requests')

@section('breadcrumb')
<h2 class="content-header-title float-left mb-0">Order Requests</h2>
<div class="breadcrumb-wrapper">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item active">Dealer Order Requests</li>
    </ol>
</div>
@endsection

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="row align-items-end mb-2">
            <div class="col-xl-3 col-md-6 col-sm-6 mb-1">
                <label class="small font-weight-bold mb-25">Request Number</label>
                <input type="text" id="filterRequestNumber" class="form-control" style="height: 38px;" placeholder="Request #...">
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
            <div class="col-12 d-flex justify-content-end align-items-center flex-wrap mt-50" style="gap: 8px;">
                <button type="button" id="filterBtn" class="btn btn-primary m-0">
                    <i data-feather="filter" class="mr-50"></i> Filter
                </button>
                <button type="button" id="resetBtn" class="btn btn-secondary m-0">
                    <i data-feather="rotate-ccw" class="mr-50"></i> Reset
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped w-100" id="order-requests-table">
                <thead class="bg-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="15%">Request Info</th>
                        <th width="24%">Dealer Info</th>
                        <th width="13%">Total Items</th>
                        <th width="13%">Total Amount</th>
                        <th width="15%">Status</th>
                        <th width="15%" class="text-center">Action</th>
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
        const clientMsg = sessionStorage.getItem('order_request_success');
        if (clientMsg) {
            toastr.success(clientMsg);
            sessionStorage.removeItem('order_request_success');
        }

        @if(session('success'))
            toastr.success(@json(session('success')));
        @endif
        @if(session('error'))
            toastr.error(@json(session('error')));
        @endif
        @if(session('warning'))
            toastr.warning(@json(session('warning')));
        @endif

        let table = $('#order-requests-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('admin.order-requests.index') }}',
                data: function (d) {
                    d.request_number = $('#filterRequestNumber').val();
                    d.dealer_search  = $('#filterDealerSearch').val();
                    d.start_date   = $('#filterStartDate').val();
                    d.end_date     = $('#filterEndDate').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'id', orderable: false, searchable: false },
                { data: 'request_info', name: 'id' },
                { data: 'dealer_info', name: 'dealer.name' },
                { data: 'total_items', name: 'total_items', searchable: false },
                { data: 'total_amount', name: 'total_amount', searchable: false, orderable: false },
                { data: 'status_badge', name: 'status' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
            ],
            drawCallback: function() {
                if(typeof feather !== 'undefined') {
                    feather.replace();
                }
            }
        });

        $('#filterBtn').click(function() { table.draw(); });
        $('#resetBtn').click(function() {
            $('#filterRequestNumber, #filterDealerSearch, #filterStartDate, #filterEndDate').val('');
            table.draw();
        });
    });
</script>
@endpush
