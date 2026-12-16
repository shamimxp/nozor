@extends('layouts.admin')
@section('title', 'Branch Management')
@section('content-header-right')
    @can('branch.create')
    <a href="{{ route('admin.branch.create') }}" class="btn btn-primary btn-sm">
        <i data-feather="plus" class="mr-25"></i> Add New Branch
    </a>
    @endcan
@endsection
@section('content')
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic w-100" id="adminBranchesTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Branch Name</th>
                        <th>Code</th>
                        <th>Phone / Email</th>
                        <th>Users</th>
                        <th>Products</th>
                        <th>POS Orders</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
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
    $('#adminBranchesTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: "{{ route('admin.branch.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'code', name: 'code' },
            { data: 'contact', orderable: false, searchable: false },
            { data: 'users_count', name: 'users_count', searchable: false },
            { data: 'branch_products_count', name: 'branch_products_count', searchable: false },
            { data: 'pos_orders_count', name: 'pos_orders_count', searchable: false },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
});
</script>
@endpush
