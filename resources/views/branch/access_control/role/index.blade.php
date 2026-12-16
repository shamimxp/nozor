@extends('layouts.branch')
@section('title', 'Branch Roles')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Branch Roles</h2>
    @if(auth('branch')->user()->can('role.add'))<a href="{{ route('branch.role.create') }}" class="btn btn-primary">+ Create Role</a>@endif
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover datatables-basic w-100" id="branchRolesTable">
            <thead><tr><th>#</th><th>Role Name</th><th>Permissions</th><th class="text-right">Action</th></tr></thead>
        </table>
    </div>
</div></div>
@endsection
@push('scripts')
<script>
$(function() {
    $('#branchRolesTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: "{{ route('branch.role.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'permissions_count', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
});
</script>
@endpush
