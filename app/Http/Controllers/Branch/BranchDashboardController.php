<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\BranchProduct;
use App\Models\InventoryPurchase;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\StockTransfer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BranchDashboardController extends Controller
{
    public function index()
    {
        $user = auth('branch')->user();
        $branch = $user->branch;
        $branchId = (int) $user->branch_id;

        $today = Carbon::today()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();

        $totalSales = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->sum('payable_amount');

        $todaySales = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today)
            ->sum('payable_amount');

        $monthSales = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', '>=', $startOfMonth)
            ->sum('payable_amount');

        $totalCollected = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->sum('paid_amount');

        $totalDue = (float) PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->sum('due_amount');

        $ordersCount = PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->count();

        $todayOrdersCount = PosOrder::where('branch_id', $branchId)
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today)
            ->count();

        $totalPurchases = (float) InventoryPurchase::where('branch_id', $branchId)
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $assignedProductsCount = BranchProduct::where('branch_id', $branchId)->count();
        $lowStockProducts = BranchProduct::with('product')
            ->where('branch_id', $branchId)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(10)
            ->get();

        $pendingIncomingToApprove = StockTransfer::where('from_branch_id', $branchId)
            ->where('status', StockTransfer::STATUS_PENDING)
            ->count();

        $approvedAwaitingReceive = StockTransfer::where('to_branch_id', $branchId)
            ->where('status', StockTransfer::STATUS_APPROVED)
            ->count();

        $topProducts = PosOrderItem::select('product_id', 'product_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_amount'))
            ->whereHas('order', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->where('order_status', '!=', 'cancelled');
            })
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_qty')
            ->limit(8)
            ->get();

        $recentOrders = PosOrder::with('customer')
            ->where('branch_id', $branchId)
            ->latest('id')
            ->limit(8)
            ->get();

        return view('branch.dashboard', compact(
            'branch',
            'totalSales',
            'todaySales',
            'monthSales',
            'totalCollected',
            'totalDue',
            'ordersCount',
            'todayOrdersCount',
            'totalPurchases',
            'assignedProductsCount',
            'lowStockProducts',
            'pendingIncomingToApprove',
            'approvedAwaitingReceive',
            'topProducts',
            'recentOrders'
        ));
    }
}
