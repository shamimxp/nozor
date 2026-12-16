@extends('layouts.branch')
@section('title', 'Edit Branch Product')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Edit Product: {{ $product->name }}</h2>
    <a href="{{ route('branch.product.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

<div class="card">
    <div class="card-body">
        <form action="{{ route('branch.product.update', $branchProduct->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @if($isOwnProduct)
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Model / SKU</label>
                    <input type="text" name="model_no" class="form-control" value="{{ old('model_no', $product->model_no) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-control" required>
                        @foreach($categories as $c)<option value="{{ $c->id }}" {{ $product->category_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Sub Category</label>
                    <select name="sub_category_id" class="form-control">
                        <option value="">-- Select --</option>
                        @foreach($subCategories as $sc)<option value="{{ $sc->id }}" {{ $product->sub_category_id == $sc->id ? 'selected' : '' }}>{{ $sc->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Unit <span class="text-danger">*</span></label>
                    <select name="unit_id" class="form-control" required>
                        @foreach($units as $u)<option value="{{ $u->id }}" {{ $product->unit_id == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Cost Price</label>
                    @if($isMainBranch)
                    <input type="number" step="0.01" min="0" name="cost_price" class="form-control" value="{{ old('cost_price', $product->cost_price) }}" required>
                    @else
                    <input type="number" step="0.01" class="form-control" value="{{ $product->cost_price }}" disabled>
                    <small class="text-muted">Only Main Branch can edit product price.</small>
                    @endif
                </div>
                <div class="col-md-4 form-group">
                    <label>Selling Price</label>
                    @if($isMainBranch)
                    <input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="{{ old('selling_price', $product->selling_price) }}" required>
                    @else
                    <input type="number" step="0.01" class="form-control" value="{{ $product->selling_price }}" disabled>
                    <small class="text-muted">Only Main Branch can edit product price.</small>
                    @endif
                </div>
                <div class="col-md-4 form-group">
                    <label>Featured Image</label>
                    <input type="file" name="featured_image" class="form-control" accept="image/*">
                </div>
                <div class="col-12 form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="statusCheck" name="status" value="1" {{ $branchProduct->status ? 'checked' : '' }}>
                        <label class="custom-control-label" for="statusCheck">Active</label>
                    </div>
                </div>
            </div>
            @else
            @if($product->is_manufacturer)
            <div class="alert alert-info p-1 mb-2">This is a manufacture product. Its selling price is automatically calculated from the Manufacture Customer Price (Product Recipe). You can update its active status in Branch POS.</div>
            @elseif($isMainBranch)
            <div class="alert alert-info p-1 mb-2">This product is assigned from another branch. You can customize its branch selling price and status.</div>
            @else
            <div class="alert alert-warning p-1 mb-2">This product is assigned from Main Branch. Only Main Branch can edit product prices; you can only update its active status in Branch POS.</div>
            @endif
            <div class="row">
                <div class="col-md-6 form-group">
                    @if($product->is_manufacturer)
                    <label>Selling Price (Manufacture Customer Price)</label>
                    <input type="number" step="0.01" class="form-control" value="{{ $branchProduct->effective_selling_price }}" disabled>
                    <small class="text-muted">Automatically calculated from Product Recipe.</small>
                    @elseif($isMainBranch)
                    <label>Branch Selling Price (Leave blank to use default ৳{{ number_format((float)$product->selling_price, 2) }})</label>
                    <input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="{{ old('selling_price', $branchProduct->selling_price) }}">
                    @else
                    <label>Selling Price (Read-only)</label>
                    <input type="number" step="0.01" class="form-control" value="{{ $branchProduct->effective_selling_price }}" disabled>
                    <small class="text-muted">Only Main Branch can edit product price.</small>
                    @endif
                </div>
                <div class="col-md-6 form-group d-flex align-items-end">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="statusCheck" name="status" value="1" {{ $branchProduct->status ? 'checked' : '' }}>
                        <label class="custom-control-label" for="statusCheck">Active in Branch POS</label>
                    </div>
                </div>
            </div>
            @endif
            <button type="submit" class="btn btn-primary">Update Product</button>
        </form>
    </div>
</div>
@endsection
