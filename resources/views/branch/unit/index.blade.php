@extends('layouts.branch')
@section('title', 'Units')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Units (Global)</h2>
    @if(auth('branch')->user()->can('unit.create'))<a href="{{ route('branch.unit.create') }}" class="btn btn-primary">+ Add Unit</a>@endif
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover datatables-basic w-100" id="branchUnitsTable">
            <thead><tr><th>#</th><th>Unit Name</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        </table>
    </div>
</div></div>
@endsection
@push('scripts')
<script>
$(function() {
    $('#branchUnitsTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: "{{ route('branch.unit.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
});
</script>
@endpush
