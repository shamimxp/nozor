@extends('layouts.admin')
@section('title', $branch->name . ' (' . $branch->code . ')')
@section('content-header-right')
    @if(!$branch->is_main && $branch->status && $branch->users->count() > 0)
    <form action="{{ route('admin.branch.login-as', $branch->id) }}" method="POST" class="d-inline" target="_blank">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm">Login as Branch</button>
    </form>
    @endif
    <a href="{{ route('admin.branch.assign-products', $branch->id) }}" class="btn btn-success btn-sm">Assign Products</a>
    <a href="{{ route('admin.branch.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
@endsection
@section('content')

<!-- Top Row: Branch Info & Branch Users side by side -->
<div class="row match-height">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Branch Info</h4></div>
            <div class="card-body">
                <p class="mb-50"><strong>Code:</strong> <code>{{ $branch->code }}</code></p>
                <p class="mb-50"><strong>Phone:</strong> {{ $branch->phone ?? '-' }}</p>
                <p class="mb-50"><strong>Email:</strong> {{ $branch->email ?? '-' }}</p>
                <p class="mb-50"><strong>Address:</strong> {{ $branch->address ?? '-' }}</p>
                <p class="mb-50"><strong>Type:</strong> {{ $branch->is_main ? 'Main Branch' : 'Sub Branch' }}</p>
                <p class="mb-0"><strong>Branch Login URL:</strong> <code>{{ url('/branch/login') }}</code></p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Branch Users ({{ $branch->users->count() }})</h4></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Name</th><th>Email</th><th>Roles</th></tr></thead>
                        <tbody>
                            @forelse($branch->users as $u)
                            <tr>
                                <td>{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>@foreach($u->getRoleNames() as $r)<span class="badge badge-light-primary">{{ $r }}</span>@endforeach</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-muted text-center">No users</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Full Width: Assigned / Owned Products with DataTable -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0">Assigned / Owned Products ({{ $branchProducts->count() }})</h4>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-hover datatables-basic" id="branchShowProductsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Branch Stock</th>
                                <th>Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($branchProducts as $idx => $bp)
                            @php
                                $p = $bp->product;
                                $img = ($p && $p->featured_image)
                                    ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
                                    : asset('images/no-image.png');
                            @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $img }}" alt="Product" width="36" height="36" class="mr-1" style="border-radius: 4px; object-fit: cover; border: 1px solid #e5e7eb;" onerror="this.src='{{ asset('images/no-image.png') }}'">
                                        <div>
                                            <strong>{{ $p?->name ?? 'Deleted' }}</strong>
                                            @if($p?->model_no)<br><small class="text-muted">{{ $p->model_no }}</small>@endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $p?->category?->name ?? '-' }}</td>
                                <td>
                                    @if($p?->is_manufacturer)
                                        <span class="badge badge-light-info">Manufacture</span>
                                    @else
                                        <span class="badge badge-light-secondary">Standard</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-light-{{ $bp->stock > 0 ? 'success' : 'danger' }}">
                                        {{ number_format((float)$bp->stock, 2) }}
                                    </span>
                                </td>
                                <td><strong>৳{{ number_format($bp->effective_selling_price, 2) }}</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    if ($.fn.DataTable) {
        $('#branchShowProductsTable').DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
            order: [[0, 'asc']],
            language: {
                emptyTable: 'No products found.',
                search: 'Search:',
                searchPlaceholder: 'Search products...'
            }
        });
    }
});
</script>
@endpush
