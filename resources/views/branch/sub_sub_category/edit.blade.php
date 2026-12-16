@extends('layouts.branch')
@section('title', 'Edit Sub Sub Category')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Edit Sub Sub Category</h2><a href="{{ route('branch.sub-sub-category.index') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    <form action="{{ route('branch.sub-sub-category.update', $subSubCategory->id) }}" method="POST">@csrf @method('PUT')
        <div class="form-group"><label>Sub Category <span class="text-danger">*</span></label>
            <select name="sub_category_id" class="form-control" required>@foreach($subCategories as $sc)<option value="{{ $sc->id }}" {{ $subSubCategory->sub_category_id == $sc->id ? 'selected' : '' }}>{{ $sc->category?->name }} &rarr; {{ $sc->name }}</option>@endforeach</select>
        </div>
        <div class="form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $subSubCategory->name) }}" required></div>
        <div class="form-group"><label><input type="checkbox" name="status" value="1" {{ $subSubCategory->status ? 'checked' : '' }}> Active</label></div>
        <button class="btn btn-primary">Update</button>
    </form>
</div></div>
@endsection
