@extends('layouts.branch')
@section('title', 'Sub Sub Categories')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Sub Sub Categories (Global)</h2>
    @if(auth('branch')->user()->can('sub_sub_category.create'))<a href="{{ route('branch.sub-sub-category.create') }}" class="btn btn-primary">+ Add Sub Sub Category</a>@endif
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive">
        <table class="table table-hover datatables-basic w-100" id="branchSubSubCategoriesTable">
            <thead><tr><th>#</th><th>Sub Category</th><th>Name</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        </table>
    </div>
</div></div>
@endsection
@push('scripts')
<script>
$(function() {
    $('#branchSubSubCategoriesTable').DataTable({
        processing: true, serverSide: true, pageLength: 15,
        ajax: "{{ route('branch.sub-sub-category.index') }}",
        columns: [
            { data: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'sub_category_name', orderable: false },
            { data: 'name', name: 'name' },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
});
</script>
@endpush
