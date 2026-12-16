@extends('layouts.admin')
@section('title', 'Create New Branch')
@section('content-header-right')
    <a href="{{ route('admin.branch.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
@endsection
@section('content')

@if($errors->any())
<div class="alert alert-danger p-1">
    <ul class="mb-0">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<form action="{{ route('admin.branch.store') }}" method="POST">
    @csrf
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Branch Information</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Branch Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Branch Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. DHK01" value="{{ old('code') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3">{{ old('address') }}</textarea>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="statusCheck" name="status" value="1" checked>
                        <label class="custom-control-label" for="statusCheck">Active Branch</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Initial Branch Admin Login</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Admin Name <span class="text-danger">*</span></label>
                        <input type="text" name="admin_name" class="form-control" value="{{ old('admin_name') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Admin Email (Login) <span class="text-danger">*</span></label>
                        <input type="email" name="admin_email" class="form-control" value="{{ old('admin_email') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Admin Phone</label>
                        <input type="text" name="admin_phone" class="form-control" value="{{ old('admin_phone') }}">
                    </div>
                    <div class="form-group">
                        <label>Password <span class="text-danger">*</span></label>
                        <input type="password" name="admin_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" name="admin_password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block mt-2">Create Branch</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
