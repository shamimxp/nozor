@extends('layouts.branch')
@section('title', 'Edit Branch Role')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="mb-0">Edit Role: {{ $role->name }}</h2><a href="{{ route('branch.role.index') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body">
    @php $assigned = $role->permissions->pluck('name')->all(); @endphp
    <form action="{{ route('branch.role.update', $role->id) }}" method="POST">@csrf @method('PUT')
        <div class="form-group"><label>Role Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $role->name) }}" required></div>
        <div class="row">
            @foreach($permissions as $module => $perms)
            <div class="col-md-4 mb-2">
                <div class="border rounded p-1">
                    <strong>{{ $module ?: 'General' }}</strong>
                    <div class="mt-50">
                        @foreach($perms as $perm)
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="p_{{ $perm->id }}" name="permissions[]" value="{{ $perm->name }}" {{ in_array($perm->name, $assigned, true) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="p_{{ $perm->id }}">{{ $perm->name }}</label>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <button class="btn btn-primary mt-1">Update Role</button>
    </form>
</div></div>
@endsection
