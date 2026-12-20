@extends('layouts.branch')
@section('title', 'Trashed Branch Users')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;"><h2 class="mb-0">Trashed Users</h2><a href="{{ route('branch.user') }}" class="btn btn-outline-secondary">Back</a></div>
<div class="card"><div class="card-body table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th class="text-right">Action</th></tr></thead>
        <tbody>
            @forelse($users as $i => $u)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $u->name }}</td>
                <td>{{ $u->email }}</td>
                <td class="text-right">
                    <form action="{{ route('branch.user.restore', $u->id) }}" method="POST" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-outline-success">Restore</button></form>
                    <form action="{{ route('branch.user.delete.forever', $u->id) }}" method="POST" class="d-inline" data-confirm="Permanently delete this user?" data-confirm-btn="Yes, delete forever">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete Forever</button></form>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="text-center text-muted">Trash is empty.</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
@endsection
