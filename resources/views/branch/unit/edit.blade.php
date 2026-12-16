@extends('layouts.branch')
@section('title', 'Edit Unit')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Edit Unit</h2><a href="{{ route('branch.unit.index') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    <form action="{{ route('branch.unit.update', $unit->id) }}" method="POST">@csrf @method('PUT')
        <div class="form-group"><label>Unit Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $unit->name) }}" required></div>
        <div class="form-group"><label><input type="checkbox" name="status" value="1" {{ $unit->status ? 'checked' : '' }}> Active</label></div>
        <button class="btn btn-primary">Update</button>
    </form>
</div></div>
@endsection
