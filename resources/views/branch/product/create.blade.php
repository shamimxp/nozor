@extends('layouts.branch')
@section('title', 'Add Branch Product')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Add Product (Standard Only)</h2>
    <a href="{{ route('branch.product.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

@if($errors->any())
<div class="alert alert-danger p-1"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body">
        <form action="{{ route('branch.product.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Model / SKU</label>
                    <input type="text" name="model_no" class="form-control" value="{{ old('model_no') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Category <span class="text-danger">*</span></label>
                    <select name="category_id" id="category_id" class="form-control" required>
                        <option value="">-- Select Category --</option>
                        @foreach($categories as $c)<option value="{{ $c->id }}" {{ old('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Sub Category</label>
                    <select name="sub_category_id" id="sub_category_id" class="form-control"><option value="">-- Select --</option></select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Sub Sub Category</label>
                    <select name="sub_sub_category_id" id="sub_sub_category_id" class="form-control"><option value="">-- Select --</option></select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Unit <span class="text-danger">*</span></label>
                    <select name="unit_id" class="form-control" required>
                        <option value="">-- Select Unit --</option>
                        @foreach($units as $u)<option value="{{ $u->id }}" {{ old('unit_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Cost Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="cost_price" class="form-control" value="{{ old('cost_price', 0) }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Selling Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="{{ old('selling_price', 0) }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Featured Image</label>
                    <input type="file" name="featured_image" class="form-control" accept="image/*">
                </div>
                <div class="col-md-6 form-group d-flex align-items-end">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="statusCheck" name="status" value="1" checked>
                        <label class="custom-control-label" for="statusCheck">Active</label>
                    </div>
                </div>
                <div class="col-12 form-group">
                    <label>Short Description</label>
                    <textarea name="short_description" class="form-control" rows="3">{{ old('short_description') }}</textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Product</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$('#category_id').on('change', function() {
    const id = $(this).val();
    $('#sub_category_id').html('<option value="">-- Select --</option>');
    $('#sub_sub_category_id').html('<option value="">-- Select --</option>');
    if (!id) return;
    $.get("{{ route('branch.get-sub-categories', ':id') }}".replace(':id', id), function(rows) {
        rows.forEach(r => $('#sub_category_id').append(`<option value="${r.id}">${r.name}</option>`));
    });
});
$('#sub_category_id').on('change', function() {
    const id = $(this).val();
    $('#sub_sub_category_id').html('<option value="">-- Select --</option>');
    if (!id) return;
    $.get("{{ route('branch.get-sub-sub-categories', ':id') }}".replace(':id', id), function(rows) {
        rows.forEach(r => $('#sub_sub_category_id').append(`<option value="${r.id}">${r.name}</option>`));
    });
});
</script>
@endpush
