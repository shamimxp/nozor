@extends('layouts.branch')
@section('title', $product->name)

@section('content')
@php
    $p = $product;
    $mainImg = ($p && $p->featured_image)
        ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
        : asset('images/no-image.png');
    $isOwn = (int) $p->branch_id === (int) $branchId;
    $stockVal = (float) $branchProduct->stock;
    $stockBadge = $stockVal <= 0 ? 'danger' : ($stockVal <= 5 ? 'warning' : 'success');
@endphp

<!-- Executive Product Header Banner -->
<div class="fieldora-banner-card mb-2">
    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
        <div class="d-flex align-items-center">
            <div class="fieldora-banner-icon mr-1">
                <i data-feather="box"></i>
            </div>
            <div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="fieldora-banner-title mb-0">{{ $p->name }}</h3>
                    <span class="badge badge-light-{{ $branchProduct->status ? 'success' : 'danger' }} text-uppercase">
                        {{ $branchProduct->status ? 'Active' : 'Inactive' }}
                    </span>
                    <span class="badge badge-light-{{ $p->is_manufacturer ? 'info' : 'secondary' }}">
                        {{ $p->is_manufacturer ? 'Manufacture Product' : 'Standard Product' }}
                    </span>
                    <span class="badge badge-light-{{ $isOwn ? 'primary' : 'dark' }}">
                        {{ $isOwn ? 'Branch Owned' : 'Assigned' }}
                    </span>
                </div>
                <p class="fieldora-banner-subtitle mb-0 mt-25">
                    SKU/Model: <strong>{{ $p->model_no ?: 'N/A' }}</strong>
                    &bull; Category: <strong>{{ $p->category?->name ?? '-' }}</strong>
                    @if($p->subCategory) &rarr; {{ $p->subCategory->name }} @endif
                    @if($p->subSubCategory) &rarr; {{ $p->subSubCategory->name }} @endif
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @if(auth('branch')->user()->can('stock_transfer.create'))
                <a href="{{ route('branch.stock-transfer.create') }}" class="btn btn-outline-primary btn-sm">
                    <i data-feather="repeat" class="mr-25"></i> Request Stock
                </a>
            @endif
            @if(!empty($isMainBranch) && auth('branch')->user()->can('product.edit'))
                <a href="{{ route('branch.product.edit', $branchProduct->id) }}" class="btn btn-primary btn-sm">
                    <i data-feather="edit" class="mr-25"></i> Edit
                </a>
            @endif
            <a href="{{ route('branch.product.index') }}" class="btn btn-outline-secondary btn-sm">
                <i data-feather="arrow-left" class="mr-25"></i> Back to List
            </a>
        </div>
    </div>
</div>

<!-- 4 Summary KPI Cards -->
<div class="row match-height">
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Branch Stock</span>
                <h3 class="mt-25 mb-0 font-weight-bolder text-{{ $stockBadge }}">
                    {{ number_format($stockVal, 2) }} <small class="text-muted">{{ $p->unit?->name ?? '' }}</small>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Effective Selling Price</span>
                <h3 class="mt-25 mb-0 font-weight-bolder" style="color: #111c38;">
                    ৳ {{ number_format($effectivePrice, 2) }}
                </h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Cost Price</span>
                <h3 class="mt-25 mb-0 font-weight-bolder text-secondary">
                    ৳ {{ number_format($effectiveCost, 2) }}
                </h3>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-2">
        <div class="card fieldora-stat-card mb-0 h-100">
            <div class="card-body py-1">
                <span class="fieldora-stat-label">Branch POS Sales</span>
                <h3 class="mt-25 mb-0 font-weight-bolder text-success">
                    {{ number_format($branchSalesQty, 0) }} <small class="text-muted">(৳{{ number_format($branchSalesRevenue, 0) }})</small>
                </h3>
            </div>
        </div>
    </div>
</div>

<!-- Main 2-Column Details -->
<div class="row">
    <!-- Left Column: Product Image & Gallery -->
    <div class="col-lg-4">
        <div class="card mb-2">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Product Image</h4>
            </div>
            <div class="card-body pt-2 text-center">
                <div class="p-1 rounded mb-1" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <img src="{{ $mainImg }}"
                         alt="{{ $p->name }}"
                         class="img-fluid img-preview-trigger"
                         data-preview-url="{{ $mainImg }}"
                         data-preview-title="{{ $p->name }}"
                         title="Click to zoom image"
                         style="max-height: 280px; width: 100%; object-fit: contain; cursor: zoom-in; border-radius: 8px;"
                         onerror="this.src='{{ asset('images/no-image.png') }}'">
                </div>

                @if($p->gallery && $p->gallery->count() > 0)
                <div class="d-flex flex-wrap justify-content-center mt-1" style="gap: 8px;">
                    @foreach($p->gallery as $g)
                        @php $gImg = asset(trim(config('imagepath.product'), '/') . '/' . ltrim($g->image, '/')); @endphp
                        <img src="{{ $gImg }}"
                             class="img-preview-trigger"
                             data-preview-url="{{ $gImg }}"
                             data-preview-title="{{ $p->name }} (Gallery)"
                             style="width: 56px; height: 56px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; cursor: zoom-in;"
                             onerror="this.src='{{ asset('images/no-image.png') }}'">
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Discount &amp; Pricing Info</h4>
            </div>
            <div class="card-body pt-2">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">{{ $p->is_manufacturer ? 'Mfg Customer Price:' : 'Default Price:' }}</td>
                        <td class="text-right font-weight-bold">৳{{ number_format((float)($p->is_manufacturer ? $effectivePrice : ((float)$p->selling_price > 0 ? $p->selling_price : $effectivePrice)), 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Branch Override:</td>
                        <td class="text-right font-weight-bold">
                            @if($p->is_manufacturer)
                                <span class="text-info">Auto (Mfg Customer Price)</span>
                            @else
                                {{ $branchProduct->selling_price !== null ? '৳' . number_format((float)$branchProduct->selling_price, 2) : 'Using Default' }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Discount Type:</td>
                        <td class="text-right">{{ $p->discount_type ? ucfirst($p->discount_type) : 'None' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Discount Value:</td>
                        <td class="text-right font-weight-bold text-danger">
                            @if(($p->discount_amount ?? 0) > 0)
                                {{ $p->discount_type === 'percentage' ? $p->discount_amount . '%' : '৳' . number_format((float)$p->discount_amount, 2) }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Specifications, Description & Stock Ledger -->
    <div class="col-lg-8">
        <div class="card mb-2">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Product Specifications</h4>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <tbody>
                            <tr>
                                <th style="width: 28%; background: #f8fafc;">Product Name</th>
                                <td><strong>{{ $p->name }}</strong></td>
                            </tr>
                            <tr>
                                <th style="background: #f8fafc;">SKU / Model No</th>
                                <td>{{ $p->model_no ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: #f8fafc;">Category Path</th>
                                <td>
                                    {{ $p->category?->name ?? '-' }}
                                    @if($p->subCategory) &rarr; {{ $p->subCategory->name }} @endif
                                    @if($p->subSubCategory) &rarr; {{ $p->subSubCategory->name }} @endif
                                </td>
                            </tr>
                            <tr>
                                <th style="background: #f8fafc;">Unit</th>
                                <td>{{ $p->unit?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th style="background: #f8fafc;">Product Type</th>
                                <td>{{ $p->is_manufacturer ? 'Manufacture Product (Stock via Transfer Only)' : 'Standard Product' }}</td>
                            </tr>
                            <tr>
                                <th style="background: #f8fafc;">Ownership</th>
                                <td>{{ $isOwn ? 'Created by this Branch' : 'Assigned from Main Branch' }}</td>
                            </tr>
                            <tr>
                                <th style="background: #f8fafc;">Added to Branch</th>
                                <td>{{ $branchProduct->created_at?->format('d M Y, h:i A') ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if(!empty($p->short_description))
                <div class="mt-2 pt-2 border-top">
                    <h6 class="font-weight-bold text-dark mb-1">Product Description</h6>
                    <div class="p-1 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        {!! $p->short_description !!}
                    </div>
                </div>
                @endif

                @if($p->attributes && $p->attributes->count() > 0)
                <div class="mt-2 pt-2 border-top">
                    <h6 class="font-weight-bold text-dark mb-1">Attributes</h6>
                    <div class="d-flex flex-wrap" style="gap: 8px;">
                        @foreach($p->attributes as $attr)
                            <span class="badge badge-light-primary px-1 py-50">
                                {{ $attr->attribute?->name ?? 'Attr' }}: <strong>{{ $attr->value }}</strong>
                            </span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Recent Branch Stock Movement History -->
        <div class="card">
            <div class="card-header border-bottom">
                <h4 class="card-title mb-0">Recent Branch Stock Ledger (Last 10)</h4>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Reference</th>
                                <th class="text-center">Qty</th>
                                <th class="text-center">Before &rarr; After</th>
                                <th>Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentStockLogs as $log)
                            <tr>
                                <td><small>{{ $log->created_at?->format('d M Y, h:i A') }}</small></td>
                                <td>
                                    <span class="badge badge-light-{{ $log->type === 'in' ? 'success' : 'danger' }} text-uppercase">
                                        {{ $log->type }} ({{ $log->stock_type }})
                                    </span>
                                </td>
                                <td><code>{{ $log->reference_no ?? '-' }}</code></td>
                                <td class="text-center font-weight-bold text-{{ $log->type === 'in' ? 'success' : 'danger' }}">
                                    {{ $log->type === 'in' ? '+' : '-' }}{{ number_format((float)$log->quantity, 2) }}
                                </td>
                                <td class="text-center">
                                    {{ number_format((float)$log->before_stock, 2) }} &rarr; <strong>{{ number_format((float)$log->after_stock, 2) }}</strong>
                                </td>
                                <td><small class="text-muted">{{ $log->note ?? '-' }}</small></td>
                            </tr>
                            @empty
                            <tr><td colspan="6" class="text-center text-muted py-2">No stock movements recorded in this branch yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('admin.partials.image-preview-modal')
@endsection
