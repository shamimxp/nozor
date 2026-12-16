@extends('layouts.branch')
@section('title', 'Purchase #' . $purchase->purchase_number)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="mb-0">Purchase #{{ $purchase->purchase_number }}</h2>
    <div>
        @if($purchase->status === 'pending')
        <form action="{{ route('branch.purchase.receive', $purchase->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Receive stock into this branch?')">
            @csrf
            <button type="submit" class="btn btn-success mr-50">Receive Stock</button>
        </form>
        <form action="{{ route('branch.purchase.cancel', $purchase->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Cancel this purchase?')">
            @csrf
            <button type="submit" class="btn btn-outline-danger mr-50">Cancel</button>
        </form>
        @endif
        <a href="{{ route('branch.purchase.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <div class="row mb-2">
            <div class="col-md-4"><strong>Vendor:</strong> {{ $purchase->vendor?->name ?? '-' }}</div>
            <div class="col-md-4"><strong>Date:</strong> {{ $purchase->purchase_date?->format('d M Y') }}</div>
            <div class="col-md-4"><strong>Status:</strong> <span class="badge badge-light-{{ $purchase->status === 'received' ? 'success' : ($purchase->status === 'cancelled' ? 'danger' : 'warning') }}">{{ strtoupper($purchase->status) }}</span></div>
        </div>
        <table class="table table-bordered">
            <thead><tr><th>Product</th><th>Qty</th><th>Unit Cost</th><th>Total</th></tr></thead>
            <tbody>
                @foreach($purchase->items as $item)
                @php
                    $p = $item->product;
                    $img = ($p && $p->featured_image)
                        ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
                        : asset('images/no-image.png');
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="{{ $img }}" alt="Product" width="38" height="38" class="mr-1" style="border-radius: 6px; object-fit: cover; border: 1px solid #e5e7eb;" onerror="this.src='{{ asset('images/no-image.png') }}'">
                            <div>
                                <strong>{{ $p?->name ?? 'Deleted' }}</strong>
                                @if($p?->model_no)<br><small class="text-muted">{{ $p->model_no }}</small>@endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td>৳{{ number_format((float)$item->purchase_price, 2) }}</td>
                    <td><strong>৳{{ number_format((float)$item->purchase_price * (float)$item->quantity, 2) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="text-right mt-2">
            <p class="mb-25">Total: <strong>৳{{ number_format((float)$purchase->total_amount, 2) }}</strong></p>
            <p class="mb-25">Paid: <strong>৳{{ number_format((float)$purchase->paid_amount, 2) }}</strong></p>
            <p class="mb-0 text-danger">Due: <strong>৳{{ number_format((float)$purchase->due_amount, 2) }}</strong></p>
        </div>
    </div>
</div>
@endsection
