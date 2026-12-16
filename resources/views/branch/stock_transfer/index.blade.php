@extends('layouts.branch')
@section('title', 'Branch Stock Transfers')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Stock Transfer Requests</h2>
    <a href="{{ route('branch.stock-transfer.create') }}" class="btn btn-primary">+ New Stock Request</a>
</div>

<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-4 form-group mb-1">
                <label class="small font-weight-bold">Direction</label>
                <select id="filter_direction" class="form-control select2">
                    <option value="">All Requests</option>
                    <option value="outgoing">My Requests (To Receive)</option>
                    <option value="incoming">Incoming Requests (To Approve)</option>
                </select>
            </div>
            <div class="col-md-4 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_transfer_status" class="form-control select2">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="received">Received</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="col-md-2 form-group mb-1">
                <button type="button" id="resetTransferFilter" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic w-100" id="branchStockTransfersTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Request #</th>
                        <th>Type</th>
                        <th>From Branch</th>
                        <th>To Branch</th>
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
    var table = $('#branchStockTransfersTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: {
            url: "{{ route('branch.stock-transfer.index') }}",
            data: function(d) {
                d.direction = $('#filter_direction').val();
                d.status = $('#filter_transfer_status').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'transfer_number', name: 'transfer_number' },
            { data: 'type_badge', orderable: false, searchable: false },
            { data: 'from_branch_name', orderable: false },
            { data: 'to_branch_name', orderable: false },
            { data: 'items_count', orderable: false, searchable: false },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'created_date', name: 'created_at', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
    $('#filter_direction, #filter_transfer_status').on('change', () => table.ajax.reload());
    $('#resetTransferFilter').on('click', () => {
        $('#filter_direction, #filter_transfer_status').val('').trigger('change.select2');
        table.ajax.reload();
    });
});
</script>
@endpush
