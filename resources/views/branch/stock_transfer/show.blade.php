@extends('layouts.branch')
@section('title', 'Stock Transfer #' . $transfer->transfer_number)

@push('styles')
<style>
    .st-stepper {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        position: relative;
        gap: 12px;
    }
    .st-step {
        flex: 1;
        text-align: center;
        position: relative;
        z-index: 1;
    }
    .st-step-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
        margin-bottom: 6px;
        border: 2px solid #cbd5e1;
        background: #ffffff;
        color: #64748b;
    }
    .st-step.done .st-step-circle {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
    }
    .st-step.active .st-step-circle {
        background: #111c38;
        border-color: #111c38;
        color: #ffffff;
        box-shadow: 0 0 0 4px rgba(17, 28, 56, 0.14);
    }
    .st-step.cancelled .st-step-circle {
        background: #e11d48;
        border-color: #e11d48;
        color: #ffffff;
    }
    .st-timeline {
        position: relative;
        padding-left: 20px;
        border-left: 2px solid #e2e8f0;
        margin-left: 6px;
    }
    .st-timeline-item {
        position: relative;
        padding-bottom: 14px;
    }
    .st-timeline-item:last-child {
        padding-bottom: 0;
    }
    .st-timeline-dot {
        position: absolute;
        left: -26px;
        top: 3px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #111c38;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px #cbd5e1;
    }
    .st-timeline-dot.dot-success { background: #10b981; box-shadow: 0 0 0 2px #a7f3d0; }
    .st-timeline-dot.dot-info { background: #0284c7; box-shadow: 0 0 0 2px #bae6fd; }
    .st-timeline-dot.dot-danger { background: #e11d48; box-shadow: 0 0 0 2px #fecdd3; }
    .st-note-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #111c38;
        border-radius: 6px;
        padding: 8px 12px;
        margin-bottom: 8px;
    }
    .st-note-box.note-success { border-left-color: #10b981; }
    .st-note-box.note-info { border-left-color: #0284c7; }
    .st-note-box.note-danger { border-left-color: #e11d48; background: #fff1f2; }
    @media print {
        .d-print-none { display: none !important; }
    }
</style>
@endpush

@section('content')
@php
    $badge = match($transfer->status) {
        'pending' => 'warning',
        'approved' => 'info',
        'received' => 'success',
        'cancelled' => 'danger',
        default => 'secondary',
    };
    $canApprove = $transfer->status === 'pending' && (int)$transfer->from_branch_id === (int)$branchId;
    $canReceive = $transfer->status === 'approved' && (int)$transfer->to_branch_id === (int)$branchId;
    $canCancel = in_array($transfer->status, ['pending', 'approved'], true);

    $totalRequested = $transfer->items->sum(fn($i) => (float)$i->requested_qty);
    $totalApproved = $transfer->items->sum(fn($i) => (float)($i->approved_qty ?? 0));
    $totalReceived = $transfer->items->sum(fn($i) => (float)($i->received_qty ?? 0));

    $step1State = 'done';
    $step2State = in_array($transfer->status, ['approved', 'received']) ? 'done' : ($transfer->status === 'pending' ? 'active' : 'cancelled');
    $step3State = $transfer->status === 'received' ? 'done' : ($transfer->status === 'approved' ? 'active' : ($transfer->status === 'cancelled' ? 'cancelled' : ''));
@endphp

<!-- Executive Header Banner -->
<div class="st-screen-view">
<div class="fieldora-banner-card mb-2">
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
        <div class="d-flex align-items-center">
            <div class="fieldora-banner-icon mr-1">
                <i data-feather="repeat"></i>
            </div>
            <div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="fieldora-banner-title mb-0">Stock Transfer #{{ $transfer->transfer_number }}</h3>
                    <span class="badge badge-light-{{ $badge }} text-uppercase font-weight-bold px-1 py-25">{{ $transfer->status }}</span>
                </div>
                <p class="fieldora-banner-subtitle mb-0 mt-25">
                    <strong>{{ $transfer->fromBranch?->name ?? 'N/A' }}</strong>
                    <span class="mx-50">&rarr;</span>
                    <strong>{{ $transfer->toBranch?->name ?? 'N/A' }}</strong>
                    &bull; Created {{ $transfer->created_at?->format('d M Y, h:i A') }}
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center d-print-none" style="gap: 8px;">
            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm">
                <i data-feather="printer" class="mr-25"></i> Print
            </button>
            <a href="{{ route('branch.stock-transfer.index') }}" class="btn btn-outline-secondary btn-sm">
                <i data-feather="arrow-left" class="mr-25"></i> Back to List
            </a>
        </div>
    </div>
</div>

@if($errors->any())
<div class="alert alert-danger p-1 mb-2">
    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<!-- Progress Stepper Card -->
<div class="card mb-2">
    <div class="card-body py-2">
        <div class="st-stepper">
            <div class="st-step {{ $step1State }}">
                <div class="st-step-circle"><i data-feather="check" style="width:16px;height:16px;"></i></div>
                <div class="font-weight-bold text-dark">1. Requested</div>
                <small class="text-muted d-block">{{ $transfer->created_at?->format('d M Y, h:i A') }}</small>
                <small class="text-muted">by {{ $transfer->requestedByAdmin?->name ?? $transfer->requestedByBranchUser?->name ?? 'System' }}</small>
            </div>
            <div class="st-step {{ $step2State }}">
                <div class="st-step-circle">
                    @if($step2State === 'done')<i data-feather="check" style="width:16px;height:16px;"></i>
                    @elseif($step2State === 'cancelled')<i data-feather="x" style="width:16px;height:16px;"></i>
                    @else 2 @endif
                </div>
                <div class="font-weight-bold text-dark">2. Approved</div>
                @if($transfer->approved_at)
                    <small class="text-muted d-block">{{ $transfer->approved_at->format('d M Y, h:i A') }}</small>
                    <small class="text-muted">by {{ $transfer->approvedByAdmin?->name ?? $transfer->approvedByBranchUser?->name ?? 'System' }}</small>
                @else
                    <small class="text-muted">{{ $transfer->status === 'cancelled' ? 'Cancelled' : 'Pending supplier approval' }}</small>
                @endif
            </div>
            <div class="st-step {{ $step3State }}">
                <div class="st-step-circle">
                    @if($step3State === 'done')<i data-feather="check" style="width:16px;height:16px;"></i>
                    @elseif($step3State === 'cancelled')<i data-feather="x" style="width:16px;height:16px;"></i>
                    @else 3 @endif
                </div>
                <div class="font-weight-bold text-dark">3. Received &amp; Transferred</div>
                @if($transfer->received_at)
                    <small class="text-success font-weight-bold d-block">{{ $transfer->received_at->format('d M Y, h:i A') }}</small>
                    <small class="text-muted">by {{ $transfer->receivedByAdmin?->name ?? $transfer->receivedByBranchUser?->name ?? 'System' }}</small>
                @else
                    <small class="text-muted">{{ $transfer->status === 'cancelled' ? 'Cancelled' : 'Waiting for receiver confirmation' }}</small>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- 4 Summary Stat Cards -->
<div class="row match-height">
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Total Line Items</span>
                <h3 class="mt-25 mb-0 font-weight-bolder" style="color:#111c38;">{{ $transfer->items->count() }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Total Requested Qty</span>
                <h3 class="mt-25 mb-0 font-weight-bolder text-primary">{{ number_format($totalRequested, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Total Approved Qty</span>
                <h3 class="mt-25 mb-0 font-weight-bolder text-info">{{ $transfer->approved_at ? number_format($totalApproved, 2) : '—' }}</h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Total Received Qty</span>
                <h3 class="mt-25 mb-0 font-weight-bolder text-success">{{ $transfer->received_at ? number_format($totalReceived, 2) : '—' }}</h3>
            </div>
        </div>
    </div>
</div>

<!-- Main Content: Items Left (8 cols) + Branch Info, Notes & Timeline Right (4 cols) -->
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Transferred Products</h4>
            </div>
            <div class="card-body pt-2">
                @if($canApprove)
                    <form action="{{ route('branch.stock-transfer.approve', $transfer->id) }}" method="POST">
                        @csrf
                        <div class="alert alert-warning p-1 mb-2">
                            Adjust approved quantities as needed (within <strong>Net Available</strong> stock). Stock will transfer only when the requesting branch confirms Receive.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        <th>Source Stock (Phys / Resv / Net)</th>
                                        <th class="text-center">Requested</th>
                                        <th style="width: 150px;">Approve Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transfer->items as $idx => $item)
                                    @php
                                        $p = $item->product;
                                        $img = ($p && $p->featured_image) ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/')) : asset('images/no-image.png');
                                        $phys = (float)($availableStocks[$item->id] ?? 0);
                                        $resv = (float)($reservedStocks[$item->id] ?? 0);
                                        $net = max(0, $phys - $resv);
                                    @endphp
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $img }}" width="38" height="38" class="mr-1" style="border-radius:6px;object-fit:cover;border:1px solid #e5e7eb;" onerror="this.src='{{ asset('images/no-image.png') }}'">
                                                <div>
                                                    <strong>{{ $p?->name ?? 'Deleted Product' }}</strong>
                                                    @if($p?->model_no)<br><small class="text-muted">{{ $p->model_no }}</small>@endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-light-secondary">Phys: {{ number_format($phys, 2) }}</span>
                                            @if($resv > 0)<span class="badge badge-light-warning">Resv: {{ number_format($resv, 2) }}</span>@endif
                                            <span class="badge badge-light-{{ $net > 0 ? 'success' : 'danger' }}">Net: {{ number_format($net, 2) }}</span>
                                        </td>
                                        <td class="text-center font-weight-bold">{{ number_format((float)$item->requested_qty, 2) }}</td>
                                        <td>
                                            <input type="number" step="0.01" min="0" max="{{ $net }}" name="approved_qty[{{ $item->id }}]" class="form-control form-control-sm" value="{{ old('approved_qty.' . $item->id, min((float)$item->requested_qty, $net)) }}" required>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-group mt-1">
                            <label class="font-weight-bold">Approve Note (Optional)</label>
                            <input type="text" name="approve_note" class="form-control" placeholder="Add approval remarks...">
                        </div>
                        <button type="submit" class="btn btn-success">Approve Request</button>
                    </form>
                @elseif($canReceive)
                    <form action="{{ route('branch.stock-transfer.receive', $transfer->id) }}" method="POST">
                        @csrf
                        <div class="alert alert-info p-1 mb-2">
                            Received quantity must <strong>strictly equal</strong> the Approved quantity. Confirming Receive immediately deducts stock from <strong>{{ $transfer->fromBranch?->name }}</strong> and adds it to your branch.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        <th class="text-center">Requested</th>
                                        <th class="text-center">Approved</th>
                                        <th style="width: 150px;">Receive Qty (Exact)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transfer->items as $idx => $item)
                                    @php
                                        $p = $item->product;
                                        $img = ($p && $p->featured_image) ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/')) : asset('images/no-image.png');
                                    @endphp
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="{{ $img }}" width="38" height="38" class="mr-1" style="border-radius:6px;object-fit:cover;border:1px solid #e5e7eb;" onerror="this.src='{{ asset('images/no-image.png') }}'">
                                                <div>
                                                    <strong>{{ $p?->name ?? 'Deleted Product' }}</strong>
                                                    @if($p?->model_no)<br><small class="text-muted">{{ $p->model_no }}</small>@endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">{{ number_format((float)$item->requested_qty, 2) }}</td>
                                        <td class="text-center"><span class="badge badge-light-info font-weight-bold">{{ number_format((float)$item->approved_qty, 2) }}</span></td>
                                        <td>
                                            <input type="number" step="0.01" name="received_qty[{{ $item->id }}]" class="form-control form-control-sm bg-light font-weight-bold" value="{{ $item->approved_qty }}" readonly required>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-group mt-1">
                            <label class="font-weight-bold">Receive Note (Optional)</label>
                            <input type="text" name="receive_note" class="form-control" placeholder="Add receive remarks...">
                        </div>
                        <button type="submit" class="btn btn-primary">Confirm Receive &amp; Transfer Stock</button>
                    </form>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    <th>Product</th>
                                    <th class="text-center">Requested Qty</th>
                                    <th class="text-center">Approved Qty</th>
                                    <th class="text-center">Received Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transfer->items as $idx => $item)
                                @php
                                    $p = $item->product;
                                    $img = ($p && $p->featured_image) ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/')) : asset('images/no-image.png');
                                @endphp
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="{{ $img }}" width="40" height="40" class="mr-1" style="border-radius:6px;object-fit:cover;border:1px solid #e5e7eb;" onerror="this.src='{{ asset('images/no-image.png') }}'">
                                            <div>
                                                <strong>{{ $p?->name ?? 'Deleted Product' }}</strong>
                                                @if($p?->is_manufacturer)
                                                    <span class="badge badge-light-info ml-25">Manufacture</span>
                                                @endif
                                                @if($p?->model_no)<br><small class="text-muted">SKU: {{ $p->model_no }}</small>@endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center font-weight-bold">{{ number_format((float)$item->requested_qty, 2) }}</td>
                                    <td class="text-center">
                                        @if($item->approved_qty !== null)
                                            <span class="badge badge-light-info font-weight-bold">{{ number_format((float)$item->approved_qty, 2) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($item->received_qty !== null)
                                            <span class="badge badge-light-success font-weight-bold">{{ number_format((float)$item->received_qty, 2) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-light font-weight-bold">
                                    <td colspan="2" class="text-right">Total</td>
                                    <td class="text-center">{{ number_format($totalRequested, 2) }}</td>
                                    <td class="text-center">{{ $transfer->approved_at ? number_format($totalApproved, 2) : '—' }}</td>
                                    <td class="text-center text-success">{{ $transfer->received_at ? number_format($totalReceived, 2) : '—' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif

                @if($canCancel)
                <div class="mt-2 p-2 rounded border d-print-none" style="background: #fff5f5; border-color: #fecdd3 !important;">
                    <h6 class="text-danger font-weight-bold mb-1">Cancel Transfer Request</h6>
                    <form action="{{ route('branch.stock-transfer.cancel', $transfer->id) }}" method="POST" class="d-flex flex-wrap align-items-center" style="gap: 8px;" data-confirm="Cancel this stock transfer request?" data-confirm-btn="Yes, cancel">
                        @csrf
                        <input type="text" name="cancel_reason" class="form-control form-control-sm flex-grow-1" placeholder="Enter reason for cancellation (optional)">
                        <button type="submit" class="btn btn-sm btn-danger">Cancel Request</button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Right Column: Branches, Notes & Timeline -->
    <div class="col-lg-4">
        <div class="card mb-2">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Transfer Route</h4>
            </div>
            <div class="card-body pt-2">
                <div class="p-1 rounded mb-1" style="background:#f8fafc;border:1px solid #e2e8f0;">
                    <small class="text-uppercase text-muted font-weight-bold d-block">From Branch (Supplier)</small>
                    <strong class="text-dark">{{ $transfer->fromBranch?->name ?? '-' }}</strong>
                    <span class="badge badge-light-primary ml-25">{{ $transfer->fromBranch?->code }}</span>
                    @if($transfer->fromBranch?->phone)<div class="small text-muted mt-25">{{ $transfer->fromBranch->phone }}</div>@endif
                </div>
                <div class="text-center my-25 text-muted"><i data-feather="arrow-down"></i></div>
                <div class="p-1 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;">
                    <small class="text-uppercase text-muted font-weight-bold d-block">To Branch (Requester)</small>
                    <strong class="text-dark">{{ $transfer->toBranch?->name ?? '-' }}</strong>
                    <span class="badge badge-light-success ml-25">{{ $transfer->toBranch?->code }}</span>
                    @if($transfer->toBranch?->phone)<div class="small text-muted mt-25">{{ $transfer->toBranch->phone }}</div>@endif
                </div>
            </div>
        </div>

        @if($transfer->request_note || $transfer->approve_note || $transfer->receive_note || $transfer->cancel_reason)
        <div class="card mb-2">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Remarks &amp; Notes</h4>
            </div>
            <div class="card-body pt-2">
                @if($transfer->request_note)
                <div class="st-note-box">
                    <small class="text-uppercase text-muted font-weight-bold d-block">Request Note</small>
                    <div class="text-dark">{{ $transfer->request_note }}</div>
                </div>
                @endif
                @if($transfer->approve_note)
                <div class="st-note-box note-info">
                    <small class="text-uppercase text-info font-weight-bold d-block">Approve Note</small>
                    <div class="text-dark">{{ $transfer->approve_note }}</div>
                </div>
                @endif
                @if($transfer->receive_note)
                <div class="st-note-box note-success">
                    <small class="text-uppercase text-success font-weight-bold d-block">Receive Note</small>
                    <div class="text-dark">{{ $transfer->receive_note }}</div>
                </div>
                @endif
                @if($transfer->cancel_reason)
                <div class="st-note-box note-danger">
                    <small class="text-uppercase text-danger font-weight-bold d-block">Cancel Reason</small>
                    <div class="text-danger">{{ $transfer->cancel_reason }}</div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Audit Timeline</h4>
            </div>
            <div class="card-body pt-2">
                <div class="st-timeline">
                    <div class="st-timeline-item">
                        <span class="st-timeline-dot"></span>
                        <div class="font-weight-bold text-dark">Request Created</div>
                        <small class="text-muted d-block">{{ $transfer->created_at?->format('d M Y, h:i A') }}</small>
                        <small class="text-muted">By {{ $transfer->requestedByAdmin?->name ?? $transfer->requestedByBranchUser?->name ?? 'System' }}</small>
                    </div>
                    @if($transfer->approved_at)
                    <div class="st-timeline-item">
                        <span class="st-timeline-dot dot-info"></span>
                        <div class="font-weight-bold text-info">Approved</div>
                        <small class="text-muted d-block">{{ $transfer->approved_at->format('d M Y, h:i A') }}</small>
                        <small class="text-muted">By {{ $transfer->approvedByAdmin?->name ?? $transfer->approvedByBranchUser?->name ?? 'System' }}</small>
                    </div>
                    @endif
                    @if($transfer->received_at)
                    <div class="st-timeline-item">
                        <span class="st-timeline-dot dot-success"></span>
                        <div class="font-weight-bold text-success">Received &amp; Stock Transferred</div>
                        <small class="text-muted d-block">{{ $transfer->received_at->format('d M Y, h:i A') }}</small>
                        <small class="text-muted">By {{ $transfer->receivedByAdmin?->name ?? $transfer->receivedByBranchUser?->name ?? 'System' }}</small>
                    </div>
                    @endif
                    @if($transfer->cancelled_at)
                    <div class="st-timeline-item">
                        <span class="st-timeline-dot dot-danger"></span>
                        <div class="font-weight-bold text-danger">Cancelled</div>
                        <small class="text-muted d-block">{{ $transfer->cancelled_at->format('d M Y, h:i A') }}</small>
                        <small class="text-muted">By {{ $transfer->cancelledByAdmin?->name ?? $transfer->cancelledByBranchUser?->name ?? 'System' }}</small>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
</div>

@include('partials.stock_transfer_print', ['transfer' => $transfer])
@endsection
