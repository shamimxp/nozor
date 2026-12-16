@extends('layouts.branch')
@section('title', 'My Profile')
@section('content')
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Profile Info</h4></div>
            <div class="card-body">
                <form action="{{ route('branch.profile.update') }}" method="POST">@csrf
                    <div class="form-group"><label>Name</label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                    <div class="form-group"><label>Email</label><input type="email" class="form-control" value="{{ $user->email }}" disabled></div>
                    <div class="form-group"><label>Phone</label><input type="text" name="phone_number" class="form-control" value="{{ old('phone_number', $user->phone_number) }}"></div>
                    <button class="btn btn-primary">Save Profile</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Change Password</h4></div>
            <div class="card-body">
                <form action="{{ route('branch.profile.password') }}" method="POST">@csrf
                    <div class="form-group"><label>Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="password" class="form-control" required></div>
                    <div class="form-group"><label>Confirm Password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                    <button class="btn btn-primary">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
