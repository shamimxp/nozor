@extends('layouts.branch')
@section('title', 'Edit Sub Category')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Edit Sub Category</h2><a href="{{ route('branch.sub-category.index') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    <form action="{{ route('branch.sub-category.update', $subCategory->id) }}" method="POST">@csrf @method('PUT')
        <div class="form-group"><label>Category <span class="text-danger">*</span></label>
            <select name="category_id" class="form-control" required>@foreach($categories as $c)<option value="{{ $c->id }}" {{ $subCategory->category_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select>
        </div>
        <div class="form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $subCategory->name) }}" required></div>
        <div class="form-group"><label><input type="checkbox" name="status" value="1" {{ $subCategory->status ? 'checked' : '' }}> Active</label></div>
        <button class="btn btn-primary">Update</button>
    </form>
</div></div>
@endsection
