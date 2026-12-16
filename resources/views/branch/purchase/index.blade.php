@extends('layouts.branch')
@section('title', 'Branch Purchases')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Branch Purchases</h2>
    @if(auth('branch')->user()->can('inventory_purchase.create'))
    <a href="{{ route('branch.purchase.create') }}" class="btn btn-primary">+ Create Purchase</a>
    @endif
</div>

<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-3 form-group mb-1">
                <label class="small font-weight-bold">Status</label>
                <select id="filter_purchase_status" class="form-control select2">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="received">Received</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="col-md-2 form-group mb-1">
                <button type="button" id="resetPurchaseFilter" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic w-100" id="branchPurchasesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Purchase #</th>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Due</th>
                        <th>Status</th>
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
    var table = $('#branchPurchasesTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: {
            url: "{{ route('branch.purchase.index') }}",
            data: function(d) {
                d.status = $('#filter_purchase_status').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'purchase_number', name: 'purchase_number' },
            { data: 'purchase_date', name: 'purchase_date' },
            { data: 'vendor_name', orderable: false },
            { data: 'total_amount', name: 'total_amount', searchable: false },
            { data: 'paid_amount', name: 'paid_amount', searchable: false },
            { data: 'due_amount', name: 'due_amount', searchable: false },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
    $('#filter_purchase_status').on('change', () => table.ajax.reload());
    $('#resetPurchaseFilter').on('click', () => { $('#filter_purchase_status').val('').trigger('change.select2'); table.ajax.reload(); });
});
</script>
@endpush
