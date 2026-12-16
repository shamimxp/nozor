<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Branch\BranchUser;
use App\Models\BranchProduct;
use App\Models\InventoryPurchase;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\StockTransfer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BranchAnalyticsService
{
    /**
     * Aggregated summary for every branch (used on Admin Main Dashboard).
     */
    public function getAllBranchesSummary(): array
    {
        $today = Carbon::today()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();

        $branches = Branch::orderByDesc('is_main')->orderBy('id')->get();
        $branchIds = $branches->pluck('id')->all();

        if (empty($branchIds)) {
            return [
                'branches' => [],
                'totals' => [
                    'totalSales' => 0.0,
                    'todaySales' => 0.0,
                    'monthSales' => 0.0,
                    'totalCollected' => 0.0,
                    'totalDue' => 0.0,
                    'ordersCount' => 0,
                    'lowStockCount' => 0,
                    'pendingTransfers' => 0,
                ],
                'chart' => [
                    'labels' => [],
                    'monthSales' => [],
                    'monthCollected' => [],
                    'totalSales' => [],
                    'totalDue' => [],
                ],
            ];
        }

        // 1. Aggregated POS orders per branch (single query)
        $orderAggs = PosOrder::whereIn('branch_id', $branchIds)
            ->where('order_status', '!=', 'cancelled')
            ->select(
                'branch_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('COALESCE(SUM(payable_amount), 0) as total_sales'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as total_collected'),
                DB::raw('COALESCE(SUM(due_amount), 0) as total_due'),
                DB::raw("COALESCE(SUM(CASE WHEN DATE(created_at) = '{$today}' THEN payable_amount ELSE 0 END), 0) as today_sales"),
                DB::raw("COALESCE(SUM(CASE WHEN DATE(created_at) = '{$today}' THEN 1 ELSE 0 END), 0) as today_orders"),
                DB::raw("COALESCE(SUM(CASE WHEN DATE(created_at) >= '{$startOfMonth}' THEN payable_amount ELSE 0 END), 0) as month_sales"),
                DB::raw("COALESCE(SUM(CASE WHEN DATE(created_at) >= '{$startOfMonth}' THEN paid_amount ELSE 0 END), 0) as month_collected")
            )
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        // 2. Aggregated branch products / low stock per branch (single query)
        $productAggs = BranchProduct::whereIn('branch_id', $branchIds)
            ->select(
                'branch_id',
                DB::raw('COUNT(*) as products_count'),
                DB::raw('COALESCE(SUM(CASE WHEN stock <= 5 THEN 1 ELSE 0 END), 0) as low_stock_count'),
                DB::raw('COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            )
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        // 3. Pending stock transfers per branch
        $pendingOutgoing = StockTransfer::whereIn('from_branch_id', $branchIds)
            ->where('status', StockTransfer::STATUS_PENDING)
            ->select('from_branch_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('from_branch_id')
            ->pluck('cnt', 'from_branch_id');

        $awaitingReceive = StockTransfer::whereIn('to_branch_id', $branchIds)
            ->where('status', StockTransfer::STATUS_APPROVED)
            ->select('to_branch_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('to_branch_id')
            ->pluck('cnt', 'to_branch_id');

        // 4. Staff count per branch
        $staffCounts = BranchUser::whereIn('branch_id', $branchIds)
            ->select('branch_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('branch_id')
            ->pluck('cnt', 'branch_id');

        $rows = [];
        $totals = [
            'totalSales' => 0.0,
            'todaySales' => 0.0,
            'monthSales' => 0.0,
            'totalCollected' => 0.0,
            'totalDue' => 0.0,
            'ordersCount' => 0,
            'lowStockCount' => 0,
            'pendingTransfers' => 0,
        ];

        $chartLabels = [];
        $chartMonthSales = [];
        $chartMonthCollected = [];
        $chartTotalSales = [];
        $chartTotalDue = [];

        foreach ($branches as $branch) {
            $o = $orderAggs->get($branch->id);
            $p = $productAggs->get($branch->id);

            $totalSales = (float) ($o->total_sales ?? 0);
            $todaySales = (float) ($o->today_sales ?? 0);
            $monthSales = (float) ($o->month_sales ?? 0);
            $monthCollected = (float) ($o->month_collected ?? 0);
            $totalCollected = (float) ($o->total_collected ?? 0);
            $totalDue = (float) ($o->total_due ?? 0);
            $ordersCount = (int) ($o->orders_count ?? 0);
            $todayOrders = (int) ($o->today_orders ?? 0);
            $productsCount = (int) ($p->products_count ?? 0);
            $lowStockCount = (int) ($p->low_stock_count ?? 0);
            $pendingTransfers = (int) ($pendingOutgoing[$branch->id] ?? 0) + (int) ($awaitingReceive[$branch->id] ?? 0);
            $collectionRate = $totalSales > 0 ? round(($totalCollected / $totalSales) * 100, 1) : 0.0;

            $rows[] = [
                'id' => $branch->id,
                'name' => $branch->name,
                'code' => $branch->code,
                'is_main' => (bool) $branch->is_main,
                'status' => (bool) $branch->status,
                'staff_count' => (int) ($staffCounts[$branch->id] ?? 0),
                'products_count' => $productsCount,
                'low_stock_count' => $lowStockCount,
                'orders_count' => $ordersCount,
                'today_orders' => $todayOrders,
                'today_sales' => $todaySales,
                'month_sales' => $monthSales,
                'month_collected' => $monthCollected,
                'total_sales' => $totalSales,
                'total_collected' => $totalCollected,
                'total_due' => $totalDue,
                'collection_rate' => $collectionRate,
                'pending_transfers' => $pendingTransfers,
            ];

            $totals['totalSales'] += $totalSales;
            $totals['todaySales'] += $todaySales;
            $totals['monthSales'] += $monthSales;
            $totals['totalCollected'] += $totalCollected;
            $totals['totalDue'] += $totalDue;
            $totals['ordersCount'] += $ordersCount;
            $totals['lowStockCount'] += $lowStockCount;
            $totals['pendingTransfers'] += $pendingTransfers;

            $chartLabels[] = $branch->name;
            $chartMonthSales[] = round($monthSales, 2);
            $chartMonthCollected[] = round($monthCollected, 2);
            $chartTotalSales[] = round($totalSales, 2);
            $chartTotalDue[] = round($totalDue, 2);
        }

        return [
            'branches' => $rows,
            'totals' => $totals,
            'chart' => [
                'labels' => $chartLabels,
                'monthSales' => $chartMonthSales,
                'monthCollected' => $chartMonthCollected,
                'totalSales' => $chartTotalSales,
                'totalDue' => $chartTotalDue,
            ],
        ];
    }

    /**
     * Full analytics payload for a single branch dashboard (supports date filtering).
     */
    public function getBranchDashboardData(
        Branch $branch,
        string $range = 'all',
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $branchId = (int) $branch->id;
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // Resolve date range filter
        $filterStart = null;
        $filterEnd = null;
        $filterLabel = 'All Time';

        switch ($range) {
            case 'today':
                $filterStart = $today->copy()->startOfDay();
                $filterEnd = $today->copy()->endOfDay();
                $filterLabel = 'Today (' . $today->format('d M Y') . ')';
                break;
            case 'month':
                $filterStart = $startOfMonth->copy()->startOfDay();
                $filterEnd = Carbon::now()->endOfMonth()->endOfDay();
                $filterLabel = 'This Month (' . $today->format('M Y') . ')';
                break;
            case 'year':
                $filterStart = Carbon::now()->startOfYear()->startOfDay();
                $filterEnd = Carbon::now()->endOfYear()->endOfDay();
                $filterLabel = 'This Year (' . $today->format('Y') . ')';
                break;
            case 'custom':
                if ($startDate && $endDate) {
                    try {
                        $filterStart = Carbon::parse($startDate)->startOfDay();
                        $filterEnd = Carbon::parse($endDate)->endOfDay();
                        if ($filterStart->gt($filterEnd)) {
                            [$filterStart, $filterEnd] = [$filterEnd->copy()->startOfDay(), $filterStart->copy()->endOfDay()];
                        }
                        $filterLabel = $filterStart->format('d M Y') . ' — ' . $filterEnd->format('d M Y');
                    } catch (\Throwable $e) {
                        $range = 'all';
                    }
                } else {
                    $range = 'all';
                }
                break;
            default:
                $range = 'all';
                break;
        }

        // Base POS order query (scoped to branch & non-cancelled)
        $orderQuery = PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled');

        if ($filterStart && $filterEnd) {
            $orderQuery->whereBetween('created_at', [$filterStart, $filterEnd]);
        }

        $orderStats = (clone $orderQuery)->select(
            DB::raw('COUNT(*) as orders_count'),
            DB::raw('COALESCE(SUM(payable_amount), 0) as total_sales'),
            DB::raw('COALESCE(SUM(paid_amount), 0) as total_collected'),
            DB::raw('COALESCE(SUM(due_amount), 0) as total_due')
        )->first();

        $totalSales = (float) ($orderStats->total_sales ?? 0);
        $totalCollected = (float) ($orderStats->total_collected ?? 0);
        $totalDue = (float) ($orderStats->total_due ?? 0);
        $ordersCount = (int) ($orderStats->orders_count ?? 0);
        $avgOrderValue = $ordersCount > 0 ? round($totalSales / $ordersCount, 2) : 0.0;
        $collectionRate = $totalSales > 0 ? round(($totalCollected / $totalSales) * 100, 1) : 0.0;

        // Always provide Today & This Month snapshots for KPI sub-badges
        $todaySales = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today->toDateString())
            ->sum('payable_amount');

        $todayOrdersCount = PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today->toDateString())
            ->count();

        $monthSales = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', '>=', $startOfMonth->toDateString())
            ->sum('payable_amount');

        // Purchases (filtered if date range active)
        $purchaseQuery = InventoryPurchase::where('branch_id', $branchId)
            ->where('status', '!=', 'cancelled');
        if ($filterStart && $filterEnd) {
            $purchaseQuery->whereBetween('created_at', [$filterStart, $filterEnd]);
        }
        $totalPurchases = (float) $purchaseQuery->sum('total_amount');

        // Inventory & Staff
        $assignedProductsCount = BranchProduct::where('branch_id', $branchId)->count();
        $lowStockCount = BranchProduct::where('branch_id', $branchId)->where('stock', '<=', 5)->count();
        $outOfStockCount = BranchProduct::where('branch_id', $branchId)->where('stock', '<=', 0)->count();
        $staffCount = BranchUser::where('branch_id', $branchId)->count();

        $lowStockProducts = BranchProduct::with('product')
            ->where('branch_id', $branchId)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(10)
            ->get();

        // Stock transfers
        $pendingIncomingToApprove = StockTransfer::where('from_branch_id', $branchId)
            ->where('status', StockTransfer::STATUS_PENDING)
            ->count();

        $approvedAwaitingReceive = StockTransfer::where('to_branch_id', $branchId)
            ->where('status', StockTransfer::STATUS_APPROVED)
            ->count();

        $recentTransfers = StockTransfer::with(['fromBranch', 'toBranch'])
            ->where(function ($q) use ($branchId) {
                $q->where('from_branch_id', $branchId)->orWhere('to_branch_id', $branchId);
            })
            ->latest('id')
            ->limit(8)
            ->get();

        // Top selling products (filtered by date range if active)
        $topProducts = PosOrderItem::select(
            'product_id',
            'product_name',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(subtotal) as total_amount')
        )
            ->whereHas('order', function ($q) use ($branchId, $filterStart, $filterEnd) {
                $q->where('branch_id', $branchId)->where('order_status', '!=', 'cancelled');
                if ($filterStart && $filterEnd) {
                    $q->whereBetween('created_at', [$filterStart, $filterEnd]);
                }
            })
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_qty')
            ->limit(8)
            ->get();

        // Recent POS orders (filtered by date range if active)
        $recentOrdersQuery = PosOrder::with('customer')
            ->where('branch_id', $branchId)
            ->latest('id');
        if ($filterStart && $filterEnd) {
            $recentOrdersQuery->whereBetween('created_at', [$filterStart, $filterEnd]);
        }
        $recentOrders = $recentOrdersQuery->limit(10)->get();

        // 12-Month Trend for the selected year
        $trendYear = $filterStart ? (int) $filterStart->year : (int) date('Y');
        $monthlyRaw = PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereYear('created_at', $trendYear)
            ->select(
                DB::raw('MONTH(created_at) as m'),
                DB::raw('COALESCE(SUM(payable_amount), 0) as sales'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as collected'),
                DB::raw('COALESCE(SUM(due_amount), 0) as due'),
                DB::raw('COUNT(*) as orders')
            )
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->get()
            ->keyBy('m');

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $trendSales = [];
        $trendCollected = [];
        $trendDue = [];
        for ($m = 1; $m <= 12; $m++) {
            $row = $monthlyRaw->get($m);
            $trendSales[] = round((float) ($row->sales ?? 0), 2);
            $trendCollected[] = round((float) ($row->collected ?? 0), 2);
            $trendDue[] = round((float) ($row->due ?? 0), 2);
        }

        return [
            'branch' => $branch,
            'filter' => [
                'range' => $range,
                'startDate' => $filterStart ? $filterStart->toDateString() : ($startDate ?? ''),
                'endDate' => $filterEnd ? $filterEnd->toDateString() : ($endDate ?? ''),
                'label' => $filterLabel,
                'year' => $trendYear,
            ],
            'kpis' => [
                'totalSales' => $totalSales,
                'todaySales' => $todaySales,
                'monthSales' => $monthSales,
                'totalCollected' => $totalCollected,
                'totalDue' => $totalDue,
                'ordersCount' => $ordersCount,
                'todayOrdersCount' => $todayOrdersCount,
                'avgOrderValue' => $avgOrderValue,
                'collectionRate' => $collectionRate,
                'totalPurchases' => $totalPurchases,
                'assignedProductsCount' => $assignedProductsCount,
                'lowStockCount' => $lowStockCount,
                'outOfStockCount' => $outOfStockCount,
                'staffCount' => $staffCount,
                'pendingIncomingToApprove' => $pendingIncomingToApprove,
                'approvedAwaitingReceive' => $approvedAwaitingReceive,
            ],
            'monthlyTrends' => [
                'year' => $trendYear,
                'months' => $months,
                'sales' => $trendSales,
                'collected' => $trendCollected,
                'due' => $trendDue,
            ],
            'topProducts' => $topProducts,
            'lowStockProducts' => $lowStockProducts,
            'recentOrders' => $recentOrders,
            'recentTransfers' => $recentTransfers,
        ];
    }
}
