@extends('layouts.admin')
@section('title', 'Edit Branch - ' . $branch->name)
@section('content-header-right')
    <a href="{{ route('admin.branch.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
@endsection
@section('content')

@if($errors->any())
<div class="alert alert-danger p-1">
    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.branch.update', $branch->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Branch Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $branch->name) }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Branch Code <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $branch->code) }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $branch->phone) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $branch->email) }}">
                </div>
                <div class="col-12 form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="3">{{ old('address', $branch->address) }}</textarea>
                </div>
                @if(!$branch->is_main)
                <div class="col-12 form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="statusCheck" name="status" value="1" {{ old('status', $branch->status) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="statusCheck">Active Branch</label>
                    </div>
                </div>
                @endif
            </div>
            <button type="submit" class="btn btn-primary">Update Branch</button>
        </form>
    </div>
</div>
@endsection
