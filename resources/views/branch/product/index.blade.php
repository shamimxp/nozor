@extends('layouts.branch')
@section('title', 'Branch Products')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 8px;">
    <div>
        <h2 class="mb-0">Branch Products</h2>
        <small class="text-muted">Manage assigned &amp; branch-owned products</small>
    </div>
    @if(auth('branch')->user()->can('product.create'))
    <a href="{{ route('branch.product.create') }}" class="btn btn-primary">
        <i data-feather="plus" class="mr-25"></i> Add Product
    </a>
    @endif
</div>

<!-- Filter Card -->
<div class="card mb-2">
    <div class="card-body py-1">
        <div class="row align-items-end">
            <div class="col-md-2 col-sm-6 form-group mb-1">
                <label class="small font-weight-bold">Category</label>
                <select id="filter_category" class="form-control select2">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6 form-group mb-1">
                <label class="small font-weight-bold">Sub Category</label>
                <select id="filter_sub_category" class="form-control select2">
                    <option value="">All Sub Categories</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 form-group mb-1">
                <label class="small font-weight-bold">Type</label>
                <select id="filter_type" class="form-control select2">
                    <option value="">All Types</option>
                    <option value="standard">Standard</option>
                    <option value="manufacture">Manufacture</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 form-group mb-1">
                <label class="small font-weight-bold">Origin</label>
                <select id="filter_origin" class="form-control select2">
                    <option value="">All Origins</option>
                    <option value="owned">Branch Owned</option>
                    <option value="assigned">Assigned</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 form-group mb-1">
                <label class="small font-weight-bold">Stock Status</label>
                <select id="filter_stock_status" class="form-control select2">
                    <option value="">All Stock</option>
                    <option value="in_stock">In Stock (&gt; 5)</option>
                    <option value="low_stock">Low Stock (1 - 5)</option>
                    <option value="out_of_stock">Out of Stock (0)</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 form-group mb-1 d-flex" style="gap: 6px;">
                <button type="button" id="resetFiltersBtn" class="btn btn-outline-secondary btn-block">Reset</button>
            </div>
        </div>
    </div>
</div>

<!-- Yajra DataTable Card -->
<div class="card">
    <div class="card-header border-bottom">
        <h4 class="card-title mb-0">Product List</h4>
    </div>
    <div class="card-body pt-2">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic w-100" id="branchProductsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Origin</th>
                        <th>Branch Stock</th>
                        <th>Selling Price</th>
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
    var table = $('#branchProductsTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
        ajax: {
            url: "{{ route('branch.product.index') }}",
            data: function(d) {
                d.category_id = $('#filter_category').val();
                d.sub_category_id = $('#filter_sub_category').val();
                d.product_type = $('#filter_type').val();
                d.origin = $('#filter_origin').val();
                d.stock_status = $('#filter_stock_status').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'product_info', name: 'product_info', orderable: false },
            { data: 'category_name', name: 'category_name', orderable: false },
            { data: 'origin_badge', name: 'origin_badge', orderable: false, searchable: false },
            { data: 'stock_badge', name: 'stock', searchable: false },
            { data: 'price_formatted', name: 'selling_price', searchable: false },
            { data: 'status_badge', name: 'status', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' }
        ],
        order: [[4, 'desc']]
    });

    $('#filter_category').on('change', function() {
        var catId = $(this).val();
        $('#filter_sub_category').html('<option value="">All Sub Categories</option>').trigger('change.select2');
        if (catId) {
            $.get("{{ route('branch.get-sub-categories', ':id') }}".replace(':id', catId), function(rows) {
                rows.forEach(function(r) {
                    $('#filter_sub_category').append('<option value="' + r.id + '">' + $('<div>').text(r.name).html() + '</option>');
                });
                $('#filter_sub_category').trigger('change.select2');
            });
        }
        table.ajax.reload();
    });

    $('#filter_sub_category, #filter_type, #filter_origin, #filter_stock_status').on('change', function() {
        table.ajax.reload();
    });

    $('#resetFiltersBtn').on('click', function() {
        $('#filter_category, #filter_sub_category, #filter_type, #filter_origin, #filter_stock_status').val('').trigger('change.select2');
        $('#filter_sub_category').html('<option value="">All Sub Categories</option>').trigger('change.select2');
        table.ajax.reload();
    });
});
</script>
@endpush
