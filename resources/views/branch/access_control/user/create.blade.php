@extends('layouts.branch')
@section('title', 'Add Branch User')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Add Branch User</h2><a href="{{ route('branch.user') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    <form action="{{ route('branch.user.store') }}" method="POST">@csrf
        <div class="row">
            <div class="col-md-6 form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6 form-group"><label>Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-md-6 form-group"><label>Phone</label><input type="text" name="phone_number" class="form-control" value="{{ old('phone_number') }}"></div>
            <div class="col-md-6 form-group"><label>Roles</label>
                <select name="roles[]" class="form-control" multiple>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
            </div>
            <div class="col-md-6 form-group"><label>Password <span class="text-danger">*</span></label><input type="password" name="password" class="form-control" required></div>
            <div class="col-md-6 form-group"><label>Confirm Password <span class="text-danger">*</span></label><input type="password" name="password_confirmation" class="form-control" required></div>
        </div>
        <button class="btn btn-primary">Create User</button>
    </form>
</div></div>
@endsection
