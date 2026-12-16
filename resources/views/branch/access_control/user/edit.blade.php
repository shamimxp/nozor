@extends('layouts.branch')
@section('title', 'Edit Branch User')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Edit User: {{ $user->name }}</h2><a href="{{ route('branch.user') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    @php $userRoles = $user->roles->pluck('id')->all(); @endphp
    <form action="{{ route('branch.user.update', $user->id) }}" method="POST">@csrf
        <div class="row">
            <div class="col-md-6 form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
            <div class="col-md-6 form-group"><label>Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
            <div class="col-md-6 form-group"><label>Phone</label><input type="text" name="phone_number" class="form-control" value="{{ old('phone_number', $user->phone_number) }}"></div>
            <div class="col-md-6 form-group"><label>Roles</label>
                <select name="roles[]" class="form-control" multiple>@foreach($roles as $r)<option value="{{ $r->id }}" {{ in_array($r->id, $userRoles, true) ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach</select>
            </div>
            <div class="col-md-6 form-group"><label>New Password (Optional)</label><input type="password" name="password" class="form-control"></div>
            <div class="col-md-6 form-group"><label>Confirm New Password</label><input type="password" name="password_confirmation" class="form-control"></div>
        </div>
        <button class="btn btn-primary">Update User</button>
    </form>
</div></div>
@endsection
