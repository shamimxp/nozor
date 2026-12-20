@extends('layouts.admin')
@section('title', 'Assign Products - ' . $branch->name)

@section('content-header-right')
    <a href="{{ route('admin.branch.show', $branch->id) }}" class="btn btn-outline-info btn-sm mr-50">
        <i data-feather="eye" class="mr-25"></i> Branch Details
    </a>
    <a href="{{ route('admin.branch.index') }}" class="btn btn-outline-secondary btn-sm">
        <i data-feather="arrow-left" class="mr-25"></i> Back to Branches
    </a>
@endsection

@section('content')
<div class="row match-height">
    <!-- Left: Specific Products Assign -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Assign Specific Products</h4>
            </div>
            <div class="card-body pt-2">
                <form action="{{ route('admin.branch.assign-products.store', $branch->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="assign_mode" value="selected">
                    <div class="form-group">
                        <label class="font-weight-bold">Select Products <span class="text-danger">*</span></label>
                        <select name="product_ids[]" class="form-control select2" multiple data-placeholder="Search & select products..." required>
                            @foreach($availableProducts as $p)
                                <option value="{{ $p->id }}">
                                    {{ $p->name }} {{ $p->model_no ? "({$p->model_no})" : '' }} {{ $p->is_manufacturer ? '[Mfg]' : '' }} — ৳{{ number_format((float)($p->selling_price ?? 0), 2) }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Assigned products start with 0 stock until stock is transferred or purchased.</small>
                    </div>
                    <div class="row align-items-end">
                        <div class="col-md-7 form-group mb-md-0">
                            <label class="font-weight-bold">Custom Branch Price (Optional)</label>
                            <input type="number" step="0.01" min="0" name="selling_price" class="form-control" placeholder="Leave blank to use default product price">
                        </div>
                        <div class="col-md-5 form-group mb-0">
                            <button type="submit" class="btn btn-primary btn-block">Assign Selected</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right: Quick Bulk Assign -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Quick Bulk Assign</h4>
            </div>
            <div class="card-body pt-2 d-flex flex-column justify-content-between">
                <form action="{{ route('admin.branch.assign-products.store', $branch->id) }}" method="POST" class="mb-2">
                    @csrf
                    <input type="hidden" name="assign_mode" value="category">
                    <div class="form-group mb-1">
                        <label class="font-weight-bold">Assign Entire Category</label>
                        <select name="category_id" class="form-control select2" required>
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-block">Assign Category Products</button>
                </form>

                <div class="border-top pt-2">
                    <p class="small text-muted mb-1">Assign all active products in the catalog to <strong>{{ $branch->name }}</strong> in one click.</p>
                    <form action="{{ route('admin.branch.assign-products.store', $branch->id) }}" method="POST" data-confirm="Assign ALL active products to {{ $branch->name }}?" data-confirm-btn="Yes, assign all">
                        @csrf
                        <input type="hidden" name="assign_mode" value="all">
                        <button type="submit" class="btn btn-success btn-block">Assign All Active Products</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Assigned Products List -->
<div class="card">
    <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap">
        <h4 class="card-title mb-0">Assigned Products ({{ $assigned->count() }})</h4>
    </div>
    <div class="card-body pt-2">
        <div class="table-responsive">
            <table class="table table-hover datatables-basic" id="assignedProductsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Branch Stock</th>
                        <th>Effective Price</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assigned as $i => $bp)
                    @php
                        $p = $bp->product;
                        $img = ($p && $p->featured_image)
                            ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
                            : asset('images/no-image.png');
                    @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="{{ $img }}" width="36" height="36" class="mr-1" style="border-radius:4px; object-fit:cover; border:1px solid #e5e7eb;" onerror="this.src='{{ asset('images/no-image.png') }}'">
                                <div>
                                    <strong>{{ $p?->name ?? 'Deleted' }}</strong>
                                    @if($p?->model_no)<br><small class="text-muted">{{ $p->model_no }}</small>@endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $p?->category?->name ?? '-' }}</td>
                        <td>
                            @if($p?->is_manufacturer)
                                <span class="badge badge-light-info">Manufacture</span>
                            @else
                                <span class="badge badge-light-secondary">Standard</span>
                            @endif
                        </td>
                        <td><span class="badge badge-light-{{ $bp->stock > 0 ? 'success' : 'danger' }}">{{ number_format((float)$bp->stock, 2) }}</span></td>
                        <td><strong>৳{{ number_format($bp->effective_selling_price, 2) }}</strong></td>
                        <td class="text-right">
                            @if((float)$bp->stock <= 0)
                            <form action="{{ route('admin.branch.assign-products.remove', [$branch->id, $bp->id]) }}" method="POST" class="d-inline" data-confirm="Unassign this product?" data-confirm-btn="Yes, remove">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                            @else
                            <span class="badge badge-light-secondary">Has Stock</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    if ($.fn.DataTable) {
        $('#assignedProductsTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
            order: [[0, 'asc']],
            columnDefs: [
                { orderable: false, searchable: false, targets: [6] }
            ],
            language: {
                emptyTable: 'No products assigned yet.',
                search: 'Search:',
                searchPlaceholder: 'Search products...'
            }
        });
    }
});
</script>
@endpush
