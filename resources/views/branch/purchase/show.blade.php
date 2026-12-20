@extends('layouts.branch')
@section('title', 'Purchase #' . $purchase->purchase_number)
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
    <h2 class="mb-0">Purchase #{{ $purchase->purchase_number }}</h2>
    <div class="d-flex flex-wrap" style="gap: 6px;">
        @if($canPay && (float) $purchase->due_amount > 0 && $purchase->status !== 'cancelled')
        <button type="button" class="btn btn-success" data-toggle="modal" data-target="#showPaymentModal">
            <i data-feather="dollar-sign" class="mr-25"></i> Pay Due (৳{{ number_format((float) $purchase->due_amount, 2) }})
        </button>
        @endif
        @if($purchase->status === 'pending')
        <form action="{{ route('branch.purchase.receive', $purchase->id) }}" method="POST" class="d-inline" data-confirm="Receive stock into this branch?" data-confirm-btn="Yes, receive">
            @csrf
            <button type="submit" class="btn btn-primary">Receive Stock</button>
        </form>
        <form action="{{ route('branch.purchase.cancel', $purchase->id) }}" method="POST" class="d-inline" data-confirm="Cancel this purchase?" data-confirm-btn="Yes, cancel">
            @csrf
            <button type="submit" class="btn btn-outline-danger">Cancel</button>
        </form>
        @endif
        <a href="{{ route('branch.purchase.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="card mb-2">
    <div class="card-body">
        <div class="row mb-2">
            <div class="col-md-3"><strong>Vendor:</strong> {{ $purchase->vendor?->name ?? '-' }}</div>
            <div class="col-md-3"><strong>Branch:</strong> <span class="badge badge-light-info">{{ $purchase->branch?->name ?? ('Branch #' . $purchase->branch_id) }}</span></div>
            <div class="col-md-3"><strong>Date:</strong> {{ $purchase->purchase_date?->format('d M Y') }}</div>
            <div class="col-md-3"><strong>Status:</strong> <span class="badge badge-light-{{ $purchase->status === 'received' ? 'success' : ($purchase->status === 'cancelled' ? 'danger' : 'warning') }}">{{ strtoupper($purchase->status) }}</span></div>
        </div>
        <div class="table-responsive">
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
        </div>
        <div class="text-right mt-2">
            <p class="mb-25">Total: <strong>৳{{ number_format((float)$purchase->total_amount, 2) }}</strong></p>
            <p class="mb-25 text-success">Paid: <strong>৳{{ number_format((float)$purchase->paid_amount, 2) }}</strong></p>
            <p class="mb-0 text-danger">Due: <strong>৳{{ number_format((float)$purchase->due_amount, 2) }}</strong></p>
        </div>
    </div>
</div>

<!-- Payment History Card -->
<div class="card">
    <div class="card-header border-bottom py-1">
        <h4 class="card-title mb-0">Payment History</h4>
    </div>
    <div class="card-body pt-2">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Recorded By</th>
                        <th>Note</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchase->payments as $idx => $payment)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $payment->payment_date?->format('d M, Y') ?? '-' }}</td>
                        <td><span class="badge badge-light-primary">{{ $payment->payment_method ?: 'Cash' }}</span></td>
                        <td>{{ $payment->branchUser?->name ?? $payment->creator?->name ?? 'System' }}</td>
                        <td>{{ $payment->note ?: '-' }}</td>
                        <td class="text-right font-weight-bold text-success">৳{{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">No payment records found yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canPay && (float) $purchase->due_amount > 0 && $purchase->status !== 'cancelled')
<!-- Pay Due Modal -->
<div class="modal fade" id="showPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="showPaymentForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Pay Due — {{ $purchase->purchase_number }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-1 mb-1 bg-light">
                    <div><strong>Vendor:</strong> {{ $purchase->vendor?->name ?? '-' }}</div>
                    <div><strong>Remaining Due:</strong> <span class="text-danger font-weight-bold">৳{{ number_format((float) $purchase->due_amount, 2) }}</span></div>
                </div>
                <div class="form-group">
                    <label>Payment Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" max="{{ round((float) $purchase->due_amount, 2) }}" name="amount" value="{{ round((float) $purchase->due_amount, 2) }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Payment Date <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control">
                        <option value="Cash">Cash</option>
                        <option value="Bank">Bank</option>
                        <option value="Bkash">Bkash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label>Note</label>
                    <textarea name="note" class="form-control" rows="2" placeholder="Optional note"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="showSavePaymentBtn" class="btn btn-success">Save Payment</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
$(function() {
    $('#showPaymentForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#showSavePaymentBtn');
        btn.prop('disabled', true).text('Saving...');
        $.ajax({
            url: "{{ route('branch.purchase.payment.store', $purchase->id) }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if (window.toastr) toastr.success(res.message || 'Payment added successfully.');
                window.location.reload();
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to save payment.';
                if (window.toastr) toastr.error(msg); else alert(msg);
                btn.prop('disabled', false).text('Save Payment');
            }
        });
    });
});
</script>
@endpush
