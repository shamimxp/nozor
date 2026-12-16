@extends('layouts.admin')
@section('title', $branch->name . ' — Branch Dashboard')

@section('content')
    <!-- Content Header Row -->
    <div class="content-header row">
        <div class="content-header-left col-md-8 col-12 mb-2">
            <div class="row breadcrumbs-top">
                <div class="col-12">
                    <h2 class="content-header-title float-left mb-0">{{ $branch->name }} Dashboard</h2>
                    <div class="breadcrumb-wrapper">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Main Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.branch.index') }}">Branches</a></li>
                            <li class="breadcrumb-item active">{{ $branch->name }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <div class="content-header-right text-md-right col-md-4 col-12 mb-1">
            <span class="badge badge-light-primary py-50 px-1 font-weight-bold">
                <i data-feather="calendar" class="mr-50" style="width: 14px; height: 14px;"></i> {{ $filter['label'] }}
            </span>
        </div>
    </div>

    <section id="branch-analytical-dashboard">
        <!-- FieldOra Branch Header Banner -->
        <div class="fieldora-banner-card mb-2">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center">
                    <div class="fieldora-banner-icon mr-1">
                        <i data-feather="git-branch"></i>
                    </div>
                    <div>
                        <h3 class="fieldora-banner-title mb-25">
                            {{ $branch->name }}
                            <span class="badge badge-light-{{ $branch->is_main ? 'primary' : 'info' }} ml-50" style="font-size: 11px; vertical-align: middle;">
                                {{ $branch->is_main ? 'Main Branch' : $branch->code }}
                            </span>
                            @if(!$branch->status)
                                <span class="badge badge-light-danger ml-25" style="font-size: 11px; vertical-align: middle;">Inactive</span>
                            @endif
                        </h3>
                        <p class="fieldora-banner-subtitle mb-0">
                            Code: <strong>{{ $branch->code }}</strong>
                            @if($branch->phone) &bull; {{ $branch->phone }} @endif
                            &bull; {{ $kpis['staffCount'] }} Staff &bull; {{ $kpis['assignedProductsCount'] }} Assigned Products
                        </p>
                    </div>
                </div>
                <div class="fieldora-banner-actions d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                        <i data-feather="arrow-left" class="mr-25"></i> Main Dashboard
                    </a>
                    @can('branch.edit')
                        <a href="{{ route('admin.branch.assign-products', $branch->id) }}" class="btn btn-outline-primary btn-sm">
                            <i data-feather="box" class="mr-25"></i> Assign Products
                        </a>
                        @if(!$branch->is_main && $branch->status && $branch->users_count > 0)
                        <form action="{{ route('admin.branch.login-as', $branch->id) }}" method="POST" class="d-inline" target="_blank">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i data-feather="log-in" class="mr-25"></i> Login as Branch
                            </button>
                        </form>
                        @endif
                    @endcan
                </div>
            </div>
        </div>

        <!-- Branch Switcher + Date Range Filter Card -->
        <div class="card shadow-sm border-0 mb-2">
            <div class="card-body py-1">
                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
                    <!-- Branch Switcher -->
                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <span class="font-weight-bold text-uppercase mr-25" style="font-size: 11px; letter-spacing: 0.06em; color: #64748b;">Switch Branch:</span>
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">All Branches</a>
                        @foreach($allBranches->take(5) as $bOpt)
                            <a href="{{ route('admin.branch.dashboard', array_filter(['id' => $bOpt->id, 'range' => $filter['range'] !== 'all' ? $filter['range'] : null, 'start_date' => $filter['range'] === 'custom' ? $filter['startDate'] : null, 'end_date' => $filter['range'] === 'custom' ? $filter['endDate'] : null])) }}"
                               class="btn btn-sm {{ $bOpt->id === $branch->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $bOpt->name }}
                            </a>
                        @endforeach
                        @if($allBranches->count() > 5)
                        <select class="form-control form-control-sm d-inline-block" style="width: 190px;" onchange="if(this.value) window.location.href = this.value;">
                            <option value="">More Branches...</option>
                            @foreach($allBranches as $bOpt)
                                <option value="{{ route('admin.branch.dashboard', $bOpt->id) }}" {{ $bOpt->id === $branch->id ? 'selected' : '' }}>
                                    {{ $bOpt->name }} ({{ $bOpt->code }})
                                </option>
                            @endforeach
                        </select>
                        @endif
                    </div>

                    <!-- Date Range Filter -->
                    <form method="GET" action="{{ route('admin.branch.dashboard', $branch->id) }}" class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="{{ route('admin.branch.dashboard', ['id' => $branch->id, 'range' => 'all']) }}" class="btn {{ $filter['range'] === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">All</a>
                            <a href="{{ route('admin.branch.dashboard', ['id' => $branch->id, 'range' => 'today']) }}" class="btn {{ $filter['range'] === 'today' ? 'btn-primary' : 'btn-outline-secondary' }}">Today</a>
                            <a href="{{ route('admin.branch.dashboard', ['id' => $branch->id, 'range' => 'month']) }}" class="btn {{ $filter['range'] === 'month' ? 'btn-primary' : 'btn-outline-secondary' }}">This Month</a>
                            <a href="{{ route('admin.branch.dashboard', ['id' => $branch->id, 'range' => 'year']) }}" class="btn {{ $filter['range'] === 'year' ? 'btn-primary' : 'btn-outline-secondary' }}">This Year</a>
                        </div>
                        <input type="hidden" name="range" value="custom">
                        <input type="date" name="start_date" class="form-control form-control-sm" style="width: 140px;" value="{{ $filter['startDate'] }}" title="Start Date">
                        <input type="date" name="end_date" class="form-control form-control-sm" style="width: 140px;" value="{{ $filter['endDate'] }}" title="End Date">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Apply</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 4 Primary KPI Cards -->
        <div class="row match-height">
            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">POS Sales ({{ $filter['range'] === 'all' ? 'All Time' : ucfirst($filter['range']) }})</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #111c38; font-weight: 700;">
                                    ৳ {{ number_format($kpis['totalSales'], 2) }}
                                </h3>
                                <div class="d-flex flex-wrap font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-success py-25 px-50">Today: ৳{{ number_format($kpis['todaySales'], 0) }}</span>
                                    <span class="badge badge-light-primary py-25 px-50">Month: ৳{{ number_format($kpis['monthSales'], 0) }}</span>
                                </div>
                            </div>
                            <div style="background: rgba(17, 28, 56, 0.08); color: #111c38; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="trending-up" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Cash Collected</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #10b981; font-weight: 700;">
                                    ৳ {{ number_format($kpis['totalCollected'], 2) }}
                                </h3>
                                <div class="d-flex flex-wrap font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-success py-25 px-50">{{ $kpis['collectionRate'] }}% Collection Rate</span>
                                </div>
                            </div>
                            <div style="background: rgba(16, 185, 129, 0.1); color: #10b981; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="dollar-sign" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Outstanding Due</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #ef4444; font-weight: 700;">
                                    ৳ {{ number_format($kpis['totalDue'], 2) }}
                                </h3>
                                <div class="d-flex flex-wrap font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-info py-25 px-50">Orders: {{ number_format($kpis['ordersCount']) }}</span>
                                    <span class="badge badge-light-secondary py-25 px-50">Avg: ৳{{ number_format($kpis['avgOrderValue'], 0) }}</span>
                                </div>
                            </div>
                            <div style="background: rgba(239, 68, 68, 0.1); color: #ef4444; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="alert-circle" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12 mb-2">
                <div class="card fieldora-stat-card mb-0 h-100 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="fieldora-stat-label">Inventory &amp; Transfers</span>
                                <h3 class="fieldora-stat-value mt-50 mb-75" style="color: #111c38; font-weight: 700;">
                                    {{ number_format($kpis['assignedProductsCount']) }} <small class="text-muted" style="font-size: 13px;">Items</small>
                                </h3>
                                <div class="d-flex flex-wrap font-small-2" style="gap: 6px;">
                                    <span class="badge badge-light-{{ $kpis['lowStockCount'] > 0 ? 'warning' : 'success' }} py-25 px-50">
                                        Low Stock: {{ $kpis['lowStockCount'] }}
                                    </span>
                                    <span class="badge badge-light-info py-25 px-50">
                                        Pending Trf: {{ $kpis['pendingIncomingToApprove'] + $kpis['approvedAwaitingReceive'] }}
                                    </span>
                                </div>
                            </div>
                            <div style="background: rgba(14, 165, 233, 0.1); color: #0ea5e9; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i data-feather="layers" style="width: 22px; height: 22px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Trend Chart + Top Selling Products -->
        <div class="row match-height">
            <div class="col-lg-8 col-12 mb-2">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header d-flex justify-content-between align-items-center pb-1">
                        <div>
                            <h4 class="card-title mb-0" style="color: #111c38; font-weight: 700;">Monthly Sales &amp; Collection Trend ({{ $monthlyTrends['year'] }})</h4>
                            <small class="text-muted">{{ $branch->name }} — POS Sales vs Cash Collected vs Due</small>
                        </div>
                    </div>
                    <div class="card-body pt-0">
                        <div id="branch-monthly-trend-chart" style="min-height: 300px;"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-12 mb-2">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header border-bottom pb-1">
                        <h4 class="card-title mb-0" style="color: #111c38; font-weight: 700;">Top Selling Products</h4>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topProducts as $tp)
                                <tr>
                                    <td class="font-weight-bold">{{ $tp->product_name }}</td>
                                    <td class="text-center"><span class="badge badge-light-primary">{{ number_format((float)$tp->total_qty, 0) }}</span></td>
                                    <td class="text-right font-weight-bold">৳{{ number_format((float)$tp->total_amount, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No sales recorded in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock + Recent Stock Transfers -->
        <div class="row match-height">
            <div class="col-lg-6 col-12 mb-2">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header border-bottom d-flex justify-content-between align-items-center pb-1">
                        <h4 class="card-title mb-0" style="color: #111c38; font-weight: 700;">Critical / Low Stock (&le; 5)</h4>
                        @can('stock_transfer.create')
                        <a href="{{ route('admin.stock-transfer.create') }}" class="btn btn-sm btn-outline-primary">Transfer Stock</a>
                        @endcan
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-right">Branch Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lowStockProducts as $lp)
                                <tr>
                                    <td class="font-weight-bold">{{ $lp->product?->name ?? 'Product #' . $lp->product_id }}</td>
                                    <td class="text-right">
                                        <span class="badge badge-light-{{ $lp->stock <= 0 ? 'danger' : 'warning' }} font-weight-bold">
                                            {{ number_format((float)$lp->stock, 2) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="2" class="text-center text-success py-3">All products are well stocked!</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 col-12 mb-2">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-header border-bottom d-flex justify-content-between align-items-center pb-1">
                        <h4 class="card-title mb-0" style="color: #111c38; font-weight: 700;">Recent Stock Transfers</h4>
                        <a href="{{ route('admin.stock-transfer.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Transfer #</th>
                                    <th>Route</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentTransfers as $trf)
                                @php
                                    $trfBadge = ['pending' => 'warning', 'approved' => 'info', 'received' => 'success', 'cancelled' => 'danger'][$trf->status] ?? 'secondary';
                                @endphp
                                <tr>
                                    <td class="font-weight-bold">{{ $trf->transfer_number }}</td>
                                    <td>
                                        <small>{{ $trf->fromBranch?->name ?? '-' }} &rarr; {{ $trf->toBranch?->name ?? '-' }}</small>
                                    </td>
                                    <td class="text-center"><span class="badge badge-light-{{ $trfBadge }}">{{ ucfirst($trf->status) }}</span></td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.stock-transfer.show', $trf->id) }}" class="btn btn-sm btn-outline-info py-25 px-50">View</a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No stock transfers yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent POS Orders -->
        <div class="card shadow-sm border-0">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center pb-1">
                <h4 class="card-title mb-0" style="color: #111c38; font-weight: 700;">Recent POS Orders — {{ $branch->name }}</h4>
                <a href="{{ route('admin.pos-order.index') }}" class="btn btn-sm btn-outline-primary">All POS Orders</a>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th class="text-right">Payable</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Due</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                        <tr>
                            <td class="font-weight-bold">{{ $order->order_number }}</td>
                            <td>{{ $order->order_date?->format('d M Y') ?? $order->created_at?->format('d M Y') }}</td>
                            <td>
                                {{ $order->customer?->name ?? 'Walk-in' }}
                                @if($order->customer?->phone)
                                    <br><small class="text-muted">{{ $order->customer->phone }}</small>
                                @endif
                            </td>
                            <td class="text-right font-weight-bold">৳{{ number_format((float)$order->payable_amount, 2) }}</td>
                            <td class="text-right text-success">৳{{ number_format((float)$order->paid_amount, 2) }}</td>
                            <td class="text-right {{ $order->due_amount > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">৳{{ number_format((float)$order->due_amount, 2) }}</td>
                            <td class="text-center">
                                <span class="badge badge-light-{{ $order->order_status === 'completed' ? 'success' : ($order->order_status === 'cancelled' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($order->order_status) }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.pos-order.show', $order->id) }}" class="btn btn-sm btn-outline-info">View</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">No POS orders found for this branch in the selected range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    $(function () {
        var trendEl = document.querySelector('#branch-monthly-trend-chart');
        if (trendEl && typeof ApexCharts !== 'undefined') {
            new ApexCharts(trendEl, {
                chart: {
                    type: 'area',
                    height: 300,
                    toolbar: { show: false }
                },
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: [3, 2.5, 2] },
                series: [
                    { name: 'POS Sales', data: @json($monthlyTrends['sales']) },
                    { name: 'Collected', data: @json($monthlyTrends['collected']) },
                    { name: 'Due', data: @json($monthlyTrends['due']) }
                ],
                colors: ['#111c38', '#10b981', '#ef4444'],
                fill: {
                    type: 'gradient',
                    gradient: { opacityFrom: 0.35, opacityTo: 0.05 }
                },
                xaxis: {
                    categories: @json($monthlyTrends['months']),
                    labels: { style: { colors: '#64748b' } }
                },
                yaxis: {
                    labels: {
                        style: { colors: '#64748b' },
                        formatter: function (val) {
                            return val >= 1000 ? '৳' + (val / 1000).toFixed(1) + 'k' : '৳' + val;
                        }
                    }
                },
                grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
                tooltip: {
                    shared: true,
                    intersect: false,
                    y: {
                        formatter: function (val) {
                            return '৳ ' + Number(val).toLocaleString('en-US', { minimumFractionDigits: 2 });
                        }
                    }
                },
                legend: { position: 'top', horizontalAlign: 'right' }
            }).render();
        }

        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    });
</script>
@endpush
