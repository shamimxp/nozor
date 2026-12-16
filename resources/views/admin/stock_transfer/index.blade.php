@extends('layouts.admin')
@section('title', 'Stock Transfer Requests')
@section('content-header-right')
    @can('stock_transfer.create')
    <a href="{{ route('admin.stock-transfer.create') }}" class="btn btn-primary btn-sm">
        <i data-feather="plus" class="mr-25"></i> New Stock Request
    </a>
    @endcan
@endsection
@section('content')
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-3 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="admin_filter_status" class="form-control select2">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="received">Received</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="col-md-3 form-group mb-1">
                <label class="small font-weight-bold">From Branch</label>
                <select id="admin_filter_from" class="form-control select2">
                    <option value="">From Branch (All)</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-1">
                <label class="small font-weight-bold">To Branch</label>
                <select id="admin_filter_to" class="form-control select2">
                    <option value="">To Branch (All)</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3 form-group mb-1">
                <button type="button" id="adminResetTransferFilter" class="btn btn-outline-secondary btn-block">Reset Filters</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic w-100" id="adminStockTransfersTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Request #</th>
                        <th>From Branch (Supplier)</th>
                        <th>To Branch (Requester)</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var table = $('#adminStockTransfersTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: {
            url: "{{ route('admin.stock-transfer.index') }}",
            data: function(d) {
                d.status = $('#admin_filter_status').val();
                d.from_branch_id = $('#admin_filter_from').val();
                d.to_branch_id = $('#admin_filter_to').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'transfer_number', name: 'transfer_number' },
            { data: 'from_branch_name', orderable: false },
            { data: 'to_branch_name', orderable: false },
            { data: 'items_count', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'created_date', name: 'created_at', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });

    $('#admin_filter_status, #admin_filter_from, #admin_filter_to').on('change', () => table.ajax.reload());
    $('#adminResetTransferFilter').on('click', () => {
        $('#admin_filter_status, #admin_filter_from, #admin_filter_to').val('').trigger('change.select2');
        table.ajax.reload();
    });
});
</script>
@endpush
