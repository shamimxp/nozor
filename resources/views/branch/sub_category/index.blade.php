@extends('layouts.branch')
@section('title', 'Sub Categories')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Sub Categories (Global)</h2>
    @if(auth('branch')->user()->can('sub_category.create'))<a href="{{ route('branch.sub-category.create') }}" class="btn btn-primary">+ Add Sub Category</a>@endif
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover datatables-basic w-100" id="branchSubCategoriesTable">
            <thead><tr><th>#</th><th>Category</th><th>Name</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        </table>
    </div>
</div></div>
@endsection
@push('scripts')
<script>
$(function() {
    $('#branchSubCategoriesTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: "{{ route('branch.sub-category.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'category_name', orderable: false },
            { data: 'name', name: 'name' },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
});
</script>
@endpush
