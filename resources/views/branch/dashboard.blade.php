@extends('layouts.branch')
@section('title', 'Branch Analytical Dashboard')

@section('content')
    <!-- Content Header Row (Matches Admin Panel) -->
    <div class="content-header row">
        <div class="content-header-left col-md-9 col-12 mb-2">
            <div class="row breadcrumbs-top">
                <div class="col-12">
                    <h2 class="content-header-title float-left mb-0">{{ $branch?->name ?? 'Branch' }} Analytics</h2>
                    <div class="breadcrumb-wrapper">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('branch.dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">Branch Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <div class="content-header-right text-md-right col-md-3 col-12 d-md-block d-none">
            <div class="form-group breadcrumb-right">
                <span class="badge badge-light-primary py-50 px-1 font-weight-bold">
                    <i data-feather="calendar" class="mr-50" style="width: 14px; height: 14px;"></i> {{ date('F d, Y') }}
                </span>
            </div>
        </div>
    </div>

    <section id="analytical-dashboard">
        <!-- FieldOra Executive Header Card (Exact same style as Admin Dashboard) -->
        <div class="fieldora-banner-card mb-2">
            <div class="d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center">
                    <div class="fieldora-banner-icon mr-1">
                        <i data-feather="activity"></i>
                    </div>
                    <div>
                        <h3 class="fieldora-banner-title">{{ $branch?->name ?? 'Branch' }} &mdash; Operations &amp; Analytics Hub</h3>
                        <p class="fieldora-banner-subtitle">Branch Code: <strong>{{ $branch?->code }}</strong> &bull; Real-time POS sales, cash flow, branch stock, purchases and transfer requests</p>
                    </div>
                </div>
                <div class="fieldora-banner-actions mt-1 mt-md-0 d-flex align-items-center flex-wrap" style="gap: 8px;">
                    @if(auth('branch')->user()->can('pos_order.create'))
                    <a href="{{ route('branch.pos') }}" class="btn btn-primary btn-sm" target="_blank">
                        <i data-feather="shopping-cart" class="mr-25"></i> POS Terminal
                    </a>
                    @endif
                    @if(auth('branch')->user()->can('stock_transfer.create'))
                    <a href="{{ route('branch.stock-transfer.create') }}" class="btn btn-outline-secondary btn-sm">
                        <i data-feather="repeat" class="mr-25"></i> Stock Request
                    </a>
                    @endif
                    {{-- Centralized Purchase Model: New Purchase shortcut temporarily hidden
                    @if(auth('branch')->user()->can('inventory_purchase.create'))
                    <a href="{{ route('branch.purchase.create') }}" class="btn btn-outline-secondary btn-sm">
                        <i data-feather="truck" class="mr-25"></i> New Purchase
                    </a>
                    @endif
                    --}}
                    @if(auth('branch')->user()->can('product.create'))
                    <a href="{{ route('branch.product.create') }}" class="btn btn-outline-secondary btn-sm">
                        <i data-feather="plus" class="mr-25"></i> Add Product
                    </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- 4 Primary KPI Cards (Exact same FieldOra stat-card styling as Admin Dashboard) -->
        <div class="row match-height">
            <!-- Gross Branch Sales -->
            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Gross Branch Sales</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #111c38; font-weight: 700;">
                                    ৳ {{ number_format($totalSales, 2) }}
                                </h3>
                                <div class="d-flex flex-wrap align-items-center font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-success py-25 px-50 font-weight-bold">
                                        Today: ৳ {{ number_format($todaySales, 0) }}
                                    </span>
                                    <span class="badge badge-light-primary py-25 px-50 font-weight-bold">
                                        Month: ৳ {{ number_format($monthSales, 0) }}
                                    </span>
                                </div>
                            </div>
                            <div class="fieldora-stat-icon-wrapper" style="background: rgba(17, 28, 56, 0.08); color: #111c38; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="trending-up" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cash Collected -->
            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Realized Cash Inflow</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #10b981; font-weight: 700;">
                                    ৳ {{ number_format($totalCollected, 2) }}
                                </h3>
                                <div class="d-flex flex-wrap align-items-center font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-success py-25 px-50 font-weight-bold">
                                        <i data-feather="check-circle" style="width: 10px; height: 10px;" class="mr-25"></i> {{ $ordersCount }} Orders
                                    </span>
                                    <span class="badge badge-light-info py-25 px-50">
                                        Today: {{ $todayOrdersCount }}
                                    </span>
                                </div>
                            </div>
                            <div class="fieldora-stat-icon-wrapper" style="background: rgba(16, 185, 129, 0.1); color: #10b981; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="dollar-sign" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Outstanding Due -->
            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Outstanding Receivable Due</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #e11d48; font-weight: 700;">
                                    ৳ {{ number_format($totalDue, 2) }}
                                </h3>
                                <div class="d-flex flex-wrap align-items-center font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-danger py-25 px-50 font-weight-bold">
                                        POS Receivables
                                    </span>
                                    <span class="badge badge-light-secondary py-25 px-50">
                                        Products: {{ $assignedProductsCount }}
                                    </span>
                                </div>
                            </div>
                            <div class="fieldora-stat-icon-wrapper" style="background: rgba(225, 29, 72, 0.1); color: #e11d48; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="alert-circle" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Branch Purchases & Transfers -->
            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Branch Purchases</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #d97706; font-weight: 700;">
                                    ৳ {{ number_format($totalPurchases, 2) }}
                                </h3>
                                <div class="d-flex flex-wrap align-items-center font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-warning py-25 px-50 font-weight-bold">
                                        To Approve: {{ $pendingIncomingToApprove }}
                                    </span>
                                    <span class="badge badge-light-info py-25 px-50 font-weight-bold">
                                        To Receive: {{ $approvedAwaitingReceive }}
                                    </span>
                                </div>
                            </div>
                            <div class="fieldora-stat-icon-wrapper" style="background: rgba(217, 119, 6, 0.1); color: #d97706; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="truck" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analytics Tables -->
        <div class="row match-height">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h4 class="card-title">Top Selling Products</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead><tr><th>Product</th><th class="text-center">Qty Sold</th><th class="text-right">Revenue</th></tr></thead>
                                <tbody>
                                    @forelse($topProducts as $tp)
                                    <tr>
                                        <td><strong>{{ $tp->product_name }}</strong></td>
                                        <td class="text-center"><span class="badge badge-light-primary">{{ $tp->total_qty }}</span></td>
                                        <td class="text-right font-weight-bold">৳{{ number_format((float)$tp->total_amount, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="3" class="text-center text-muted py-2">No sales yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h4 class="card-title">Low Stock Alert (&le; 5)</h4></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead><tr><th>Product</th><th class="text-right">Branch Stock</th></tr></thead>
                                <tbody>
                                    @forelse($lowStockProducts as $bp)
                                    <tr>
                                        <td><strong>{{ $bp->product?->name ?? 'Deleted' }}</strong></td>
                                        <td class="text-right"><span class="badge badge-light-danger">{{ number_format((float)$bp->stock, 2) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="2" class="text-center text-muted py-2">All products have healthy stock.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Recent Branch POS Orders</h4>
                <a href="{{ route('branch.pos-order.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead><tr><th>Order #</th><th>Customer</th><th>Payable</th><th>Paid</th><th>Due</th><th>Status</th><th class="text-right">Action</th></tr></thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                            <tr>
                                <td><strong>{{ $order->order_number }}</strong></td>
                                <td>{{ $order->customer?->name ?? 'Walk-in' }}</td>
                                <td><strong>৳{{ number_format((float)$order->payable_amount, 2) }}</strong></td>
                                <td class="text-success">৳{{ number_format((float)$order->paid_amount, 2) }}</td>
                                <td class="text-danger">৳{{ number_format((float)$order->due_amount, 2) }}</td>
                                <td><span class="badge badge-light-{{ $order->order_status == 'completed' ? 'success' : 'danger' }} text-uppercase">{{ $order->order_status }}</span></td>
                                <td class="text-right"><a href="{{ route('branch.pos-order.show', $order->id) }}" class="btn btn-sm btn-outline-info">View</a></td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-2">No orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
