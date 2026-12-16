@extends('layouts.branch')
@section('title', 'Add Sub Category')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Add Sub Category</h2><a href="{{ route('branch.sub-category.index') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    <form action="{{ route('branch.sub-category.store') }}" method="POST">@csrf
        <div class="form-group"><label>Category <span class="text-danger">*</span></label>
            <select name="category_id" class="form-control" required>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        </div>
        <div class="form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name') }}" required></div>
        <div class="form-group"><label><input type="checkbox" name="status" value="1" checked> Active</label></div>
        <button class="btn btn-primary">Save</button>
    </form>
</div></div>
@endsection
