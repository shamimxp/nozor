@extends('layouts.branch')
@section('title', 'Branch Users')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Branch Users</h2>
    <div>
        @if(auth('branch')->user()->can('user.delete'))<a href="{{ route('branch.user.deleted') }}" class="btn btn-outline-secondary mr-50">Trash</a>@endif
        @if(auth('branch')->user()->can('user.add'))<a href="{{ route('branch.user.create') }}" class="btn btn-primary">+ Add User</a>@endif
    </div>
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover datatables-basic w-100" id="branchUsersTable">
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Roles</th><th class="text-right">Action</th></tr></thead>
        </table>
    </div>
</div></div>
@endsection
@push('scripts')
<script>
$(function() {
    $('#branchUsersTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: "{{ route('branch.user') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'email', name: 'email' },
            { data: 'phone_number', name: 'phone_number' },
            { data: 'roles_badges', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
});
</script>
@endpush
