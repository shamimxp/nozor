<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Dealer;
use App\Models\DealerOrder;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchasePayment;
use App\Models\Product;
use App\Models\ReturnOrder;
use App\Models\StockAdjustment;
use App\Models\Vendor;
use App\Models\WebOrder;
use App\Models\Worker;
use App\Models\WorkerPayment;
use App\Models\WorkerPayout;
use App\Services\ProductPriceCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BusinessReportController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $methods = [
            'dealerSalesProfit',
            'dealerDueWallet',
            'cashflowCollections',
            'returnsRefunds',
            'purchasesVendors',
            'workerProductionPayout',
            'webOrderSales',
            'stockValuationAdjustment',
        ];

        $this->authorizeAdminModule('report', [
            'report.list' => $methods,
        ]);
    }

    /**
     * Resolve effective unit cost for a product (cost_price, falling back to recipe cost for manufacture products).
     */
    protected function resolveProductUnitCost(?Product $product, array &$recipeCostCache): float
    {
        if (!$product) {
            return 0.0;
        }

        $unitCost = (float) ($product->cost_price ?? 0);
        if ($unitCost <= 0 && $product->is_manufacturer) {
            $pid = (int) $product->id;
            if (!array_key_exists($pid, $recipeCostCache)) {
                try {
                    $calc = app(ProductPriceCalculator::class)->calculate($pid, null);
                    $recipeCostCache[$pid] = (float) ($calc['total_cost_price'] ?? 0);
                } catch (\Throwable $e) {
                    $recipeCostCache[$pid] = 0.0;
                }
            }
            $unitCost = $recipeCostCache[$pid];
        }

        return $unitCost;
    }

    /**
     * Unified responder: renders Blade view, streams CSV, or downloads PDF.
     */
    protected function respondReport(Request $request, array $config)
    {
        $export = strtolower((string) $request->query('export', ''));

        if ($export === 'csv') {
            $fileName = ($config['slug'] ?? 'report') . '_' . date('Y-m-d') . '.csv';
            $headers = [
                'Content-type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename={$fileName}",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $columns = $config['columns'];
            $rows = $config['csv_rows'];

            $callback = function () use ($columns, $rows) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
                fputcsv($file, $columns);
                foreach ($rows as $row) {
                    fputcsv($file, $row);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        if ($export === 'pdf') {
            $pdf = Pdf::loadView('admin.report.pdf.generic_report_pdf', $config)
                ->setPaper('a4', $config['pdf_orientation'] ?? 'landscape');

            return $pdf->download(($config['slug'] ?? 'report') . '_' . date('Y-m-d') . '.pdf');
        }

        return view('admin.report.business_report', $config);
    }

    /**
     * 1. Dealer Sales & Profit/Loss Report
     */
    public function dealerSalesProfit(Request $request)
    {
        $query = DealerOrder::with(['dealer', 'items.product'])->latest('id');

        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', $request->dealer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->get();
        $recipeCostCache = [];

        $totalSales = 0.0;
        $totalCost = 0.0;
        $totalPaid = 0.0;
        $totalDue = 0.0;
        $rows = [];
        $csvRows = [];

        foreach ($orders as $order) {
            $orderCost = 0.0;
            foreach ($order->items as $item) {
                $unitCost = $this->resolveProductUnitCost($item->product, $recipeCostCache);
                $orderCost += $unitCost * (float) ($item->quantity ?? $item->qty ?? 0);
            }
            $orderCost = round($orderCost, 2);
            $revenue = (float) $order->grand_total;
            $profit = round($revenue - $orderCost, 2);

            if ($order->status !== 'cancelled') {
                $totalSales += $revenue;
                $totalCost += $orderCost;
                $totalPaid += (float) $order->paid;
                $totalDue += (float) $order->due;
            }

            $dealerLabel = $order->dealer ? ($order->dealer->shop_name ?: $order->dealer->name) : 'N/A';
            $dateStr = $order->order_date ? $order->order_date->format('d M, Y') : '-';
            $statusBadge = match ($order->status) {
                'delivered' => '<span class="badge badge-light-success">Delivered</span>',
                'confirm'   => '<span class="badge badge-light-info">Confirmed</span>',
                'cancelled' => '<span class="badge badge-light-danger">Cancelled</span>',
                default     => '<span class="badge badge-light-warning">' . e(ucfirst((string) $order->status)) . '</span>',
            };
            $profitClass = $profit >= 0 ? 'text-success' : 'text-danger';

            $rows[] = [
                '<a href="' . route('admin.dealer-order.show', $order->id) . '" target="_blank" class="font-weight-bold text-primary">' . e($order->order_number) . '</a>',
                e($dateStr),
                e($dealerLabel),
                $statusBadge,
                '৳ ' . number_format($revenue, 2),
                '৳ ' . number_format($orderCost, 2),
                '<strong class="' . $profitClass . '">৳ ' . number_format($profit, 2) . '</strong>',
                '৳ ' . number_format((float) $order->paid, 2),
                '<span class="' . ((float) $order->due > 0 ? 'text-danger font-weight-bold' : 'text-muted') . '">৳ ' . number_format((float) $order->due, 2) . '</span>',
            ];

            $csvRows[] = [
                $order->order_number,
                $dateStr,
                $dealerLabel,
                ucfirst((string) $order->status),
                number_format($revenue, 2, '.', ''),
                number_format($orderCost, 2, '.', ''),
                number_format($profit, 2, '.', ''),
                number_format((float) $order->paid, 2, '.', ''),
                number_format((float) $order->due, 2, '.', ''),
            ];
        }

        $netProfit = round($totalSales - $totalCost, 2);

        return $this->respondReport($request, [
            'slug'      => 'dealer_sales_profit',
            'title'     => 'Dealer Sales & Profit/Loss Report',
            'subtitle'  => 'Active (non-cancelled) totals summarized below',
            'routeName' => 'admin.report.dealer-sales-profit',
            'cards'     => [
                ['label' => 'Active Orders Sales', 'value' => '৳ ' . number_format($totalSales, 2), 'color' => 'primary'],
                ['label' => 'Estimated Cost', 'value' => '৳ ' . number_format($totalCost, 2), 'color' => 'warning'],
                ['label' => 'Net Profit / Loss', 'value' => '৳ ' . number_format($netProfit, 2), 'color' => $netProfit >= 0 ? 'success' : 'danger'],
                ['label' => 'Total Due', 'value' => '৳ ' . number_format($totalDue, 2), 'color' => 'danger'],
            ],
            'filters'   => [
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date'],
                ['type' => 'select', 'name' => 'dealer_id', 'label' => 'Dealer', 'options' => Dealer::orderBy('name')->get()->mapWithKeys(fn($d) => [$d->id => ($d->shop_name ?: $d->name)])->toArray()],
                ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Pending', 'confirm' => 'Confirmed', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']],
            ],
            'columns'   => ['Order No', 'Date', 'Dealer', 'Status', 'Grand Total', 'Cost', 'Profit/Loss', 'Paid', 'Due'],
            'rows'      => $rows,
            'csv_rows'  => $csvRows,
            'totals'    => ['Total (Non-Cancelled)', '', '', '', '৳ ' . number_format($totalSales, 2), '৳ ' . number_format($totalCost, 2), '৳ ' . number_format($netProfit, 2), '৳ ' . number_format($totalPaid, 2), '৳ ' . number_format($totalDue, 2)],
        ]);
    }

    /**
     * 2. Dealer Due & Wallet Summary Report (with Due Aging)
     */
    public function dealerDueWallet(Request $request)
    {
        $query = Dealer::with(['orders' => fn($q) => $q->where('status', '!=', 'cancelled')])->orderBy('name');

        if ($request->filled('dealer_id')) {
            $query->where('id', $request->dealer_id);
        }

        $dealers = $query->get();
        $onlyDue = $request->input('due_filter') === 'with_due';

        $totalWallet = 0.0;
        $totalDeliveredDue = 0.0;
        $totalAllDue = 0.0;
        $totalOrdersVal = 0.0;
        $rows = [];
        $csvRows = [];

        $today = Carbon::today();

        foreach ($dealers as $d) {
            $orders = $d->orders;
            $deliveredDueOrders = $orders->where('status', 'delivered')->where('due', '>', 0);
            $deliveredDue = (float) $deliveredDueOrders->sum('due');
            $allDue = (float) $orders->sum('due');

            if ($onlyDue && $deliveredDue <= 0) {
                continue;
            }

            $ordersTotal = (float) $orders->sum('grand_total');
            $paidTotal = (float) $orders->sum('paid');
            $wallet = (float) ($d->wallet_balance ?? 0);

            $oldestDueDate = $deliveredDueOrders->min('order_date');
            $agingDays = $oldestDueDate ? Carbon::parse($oldestDueDate)->diffInDays($today) : 0;
            $agingLabel = $deliveredDue > 0 ? ($agingDays . ' days') : 'Clear';

            $totalWallet += $wallet;
            $totalDeliveredDue += $deliveredDue;
            $totalAllDue += $allDue;
            $totalOrdersVal += $ordersTotal;

            $dealerDisplay = ($d->shop_name ?: $d->name);
            $rows[] = [
                '<a href="' . route('admin.dealer-wallets.show', $d->id) . '" target="_blank" class="font-weight-bold text-primary">' . e($dealerDisplay) . '</a><br><small class="text-muted">' . e($d->phone ?? '-') . '</small>',
                (string) $orders->count(),
                '৳ ' . number_format($ordersTotal, 2),
                '<span class="text-success">৳ ' . number_format($paidTotal, 2) . '</span>',
                '<span class="' . ($wallet > 0 ? 'badge badge-light-success' : 'text-muted') . '">৳ ' . number_format($wallet, 2) . '</span>',
                '<strong class="' . ($deliveredDue > 0 ? 'text-danger' : 'text-success') . '">৳ ' . number_format($deliveredDue, 2) . '</strong>',
                '৳ ' . number_format($allDue, 2),
                $deliveredDue > 0
                    ? '<span class="badge badge-light-' . ($agingDays > 30 ? 'danger' : 'warning') . '">' . e($agingLabel) . '</span>'
                    : '<span class="badge badge-light-success">Clear</span>',
            ];

            $csvRows[] = [
                $dealerDisplay . ($d->phone ? " ({$d->phone})" : ''),
                $orders->count(),
                number_format($ordersTotal, 2, '.', ''),
                number_format($paidTotal, 2, '.', ''),
                number_format($wallet, 2, '.', ''),
                number_format($deliveredDue, 2, '.', ''),
                number_format($allDue, 2, '.', ''),
                $agingLabel,
            ];
        }

        return $this->respondReport($request, [
            'slug'      => 'dealer_due_wallet_summary',
            'title'     => 'Dealer Due & Wallet Summary Report',
            'subtitle'  => 'Delivered due aging calculated from oldest unpaid delivered order',
            'routeName' => 'admin.report.dealer-due-wallet',
            'cards'     => [
                ['label' => 'Dealers Listed', 'value' => (string) count($rows), 'color' => 'primary'],
                ['label' => 'Wallet Balances Held', 'value' => '৳ ' . number_format($totalWallet, 2), 'color' => 'success'],
                ['label' => 'Delivered Orders Due', 'value' => '৳ ' . number_format($totalDeliveredDue, 2), 'color' => 'danger'],
                ['label' => 'Total All Due', 'value' => '৳ ' . number_format($totalAllDue, 2), 'color' => 'warning'],
            ],
            'filters'   => [
                ['type' => 'select', 'name' => 'dealer_id', 'label' => 'Dealer', 'options' => Dealer::orderBy('name')->get()->mapWithKeys(fn($d) => [$d->id => ($d->shop_name ?: $d->name)])->toArray()],
                ['type' => 'select', 'name' => 'due_filter', 'label' => 'Filter', 'options' => ['with_due' => 'Only Dealers with Delivered Due']],
            ],
            'columns'   => ['Dealer', 'Orders', 'Total Order Value', 'Total Paid', 'Wallet Balance', 'Delivered Due', 'All Due', 'Oldest Due Aging'],
            'rows'      => $rows,
            'csv_rows'  => $csvRows,
            'totals'    => ['Total', '', '৳ ' . number_format($totalOrdersVal, 2), '', '৳ ' . number_format($totalWallet, 2), '৳ ' . number_format($totalDeliveredDue, 2), '৳ ' . number_format($totalAllDue, 2), ''],
        ]);
    }

    /**
     * 3. Daily / Monthly Collection & Cashflow Report (All Channels)
     */
    public function cashflowCollections(Request $request)
    {
        $colQuery = Collection::where('status', 'accepted')->latest('payment_date');
        $payoutQuery = WorkerPayout::query();
        $purchasePayQuery = InventoryPurchasePayment::query();
        $cashRefundQuery = ReturnOrder::where('status', 'approved')->where('refund_type', 'cash');

        if ($request->filled('start_date')) {
            $colQuery->whereDate('payment_date', '>=', $request->start_date);
            $payoutQuery->whereDate('payment_date', '>=', $request->start_date);
            $purchasePayQuery->whereDate('payment_date', '>=', $request->start_date);
            $cashRefundQuery->whereDate('return_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $colQuery->whereDate('payment_date', '<=', $request->end_date);
            $payoutQuery->whereDate('payment_date', '<=', $request->end_date);
            $purchasePayQuery->whereDate('payment_date', '<=', $request->end_date);
            $cashRefundQuery->whereDate('return_date', '<=', $request->end_date);
        }
        if ($request->filled('payment_method')) {
            $colQuery->where('payment_method', $request->payment_method);
            $payoutQuery->where('payment_method', $request->payment_method);
            $purchasePayQuery->where('payment_method', $request->payment_method);
        }

        $collections = $colQuery->get();
        $totalInflow = (float) $collections->sum('amount');
        $workerOutflow = (float) $payoutQuery->sum('amount');
        $vendorOutflow = (float) $purchasePayQuery->sum('amount');
        $refundOutflow = (float) $cashRefundQuery->sum('refund_amount');
        $totalOutflow = round($workerOutflow + $vendorOutflow + $refundOutflow, 2);
        $netCashflow = round($totalInflow - $totalOutflow, 2);

        $rows = [];
        $csvRows = [];
        foreach ($collections as $c) {
            $dateStr = $c->payment_date ? $c->payment_date->format('d M, Y') : '-';
            $typeLabel = ucfirst(str_replace('_', ' ', (string) $c->collection_type));
            $rows[] = [
                '<span class="font-weight-bold text-primary">#' . e($c->collection_no) . '</span>',
                e($dateStr),
                '<span class="badge badge-light-info">' . e($typeLabel) . '</span>',
                '<span class="badge badge-light-secondary">' . e($c->payment_method) . '</span>',
                '<strong class="text-success">+ ৳ ' . number_format((float) $c->amount, 2) . '</strong>',
                e($c->transaction_id ?: '-'),
                e($c->note ?: '-'),
            ];
            $csvRows[] = [
                $c->collection_no,
                $dateStr,
                $typeLabel,
                $c->payment_method,
                number_format((float) $c->amount, 2, '.', ''),
                $c->transaction_id ?: '-',
                $c->note ?: '-',
            ];
        }

        // Secondary breakdown by Payment Method
        $methodBreakdown = $collections->groupBy('payment_method')->map(function ($group, $method) {
            return [
                e($method ?: 'Other'),
                (string) $group->count(),
                '৳ ' . number_format((float) $group->sum('amount'), 2),
            ];
        })->values()->toArray();

        return $this->respondReport($request, [
            'slug'            => 'cashflow_collections',
            'title'           => 'Collection & Cashflow Report (All Channels)',
            'subtitle'        => 'Inflow: Accepted Collections | Outflow: Worker Payouts (৳' . number_format($workerOutflow, 2) . ') + Vendor Payments (৳' . number_format($vendorOutflow, 2) . ') + Cash Refunds (৳' . number_format($refundOutflow, 2) . ')',
            'routeName'       => 'admin.report.cashflow-collections',
            'cards'           => [
                ['label' => 'Total Collections (Inflow)', 'value' => '৳ ' . number_format($totalInflow, 2), 'color' => 'success'],
                ['label' => 'Worker & Vendor Outflow', 'value' => '৳ ' . number_format($workerOutflow + $vendorOutflow, 2), 'color' => 'warning'],
                ['label' => 'Cash Refunds Outflow', 'value' => '৳ ' . number_format($refundOutflow, 2), 'color' => 'danger'],
                ['label' => 'Net Cashflow', 'value' => '৳ ' . number_format($netCashflow, 2), 'color' => $netCashflow >= 0 ? 'primary' : 'danger'],
            ],
            'filters'         => [
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date'],
                ['type' => 'select', 'name' => 'payment_method', 'label' => 'Payment Method', 'options' => ['Cash' => 'Cash', 'Bank' => 'Bank', 'bKash' => 'bKash', 'Nagad' => 'Nagad', 'Rocket' => 'Rocket']],
            ],
            'secondary_title' => 'Accepted Collections Breakdown by Payment Method',
            'secondary_cols'  => ['Payment Method', 'Transactions', 'Total Collected'],
            'secondary_rows'  => $methodBreakdown,
            'columns'         => ['Receipt No', 'Date', 'Channel', 'Method', 'Amount', 'Trx ID', 'Note'],
            'rows'            => $rows,
            'csv_rows'        => $csvRows,
            'totals'          => ['Total Accepted Collections', '', '', '', '৳ ' . number_format($totalInflow, 2), '', ''],
        ]);
    }

    /**
     * 4. Return & Refund Report
     */
    public function returnsRefunds(Request $request)
    {
        $query = ReturnOrder::with(['items.product'])->latest('id');

        if ($request->filled('start_date')) {
            $query->whereDate('return_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('return_date', '<=', $request->end_date);
        }
        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $returns = $query->get();

        $totalQty = 0;
        $cashRefund = 0.0;
        $walletRefund = 0.0;
        $totalRefund = 0.0;
        $rows = [];
        $csvRows = [];

        foreach ($returns as $r) {
            $qty = (int) round((float) $r->total_qty);
            $refund = (float) $r->refund_amount;
            if ($r->status === 'approved') {
                $totalQty += $qty;
                $totalRefund += $refund;
                if ($r->refund_type === 'wallet') {
                    $walletRefund += $refund;
                } else {
                    $cashRefund += $refund;
                }
            }

            $dateStr = $r->return_date ? $r->return_date->format('d M, Y') : '-';
            $rows[] = [
                '<a href="' . route('admin.returns.show', $r->id) . '" target="_blank" class="font-weight-bold text-primary">' . e($r->return_no) . '</a>',
                e($dateStr),
                $r->channel_badge,
                e($r->party_name ?? 'N/A'),
                (string) $qty . ' pcs',
                $r->refund_type_badge,
                '<strong>৳ ' . number_format($refund, 2) . '</strong>',
                $r->status_badge,
            ];

            $csvRows[] = [
                $r->return_no,
                $dateStr,
                ucfirst((string) $r->channel),
                $r->party_name ?? 'N/A',
                $qty,
                ucfirst((string) $r->refund_type),
                number_format($refund, 2, '.', ''),
                ucfirst((string) $r->status),
            ];
        }

        return $this->respondReport($request, [
            'slug'      => 'returns_refunds',
            'title'     => 'Return & Refund Report',
            'subtitle'  => 'Totals reflect Approved return orders',
            'routeName' => 'admin.report.returns-refunds',
            'cards'     => [
                ['label' => 'Approved Returned Qty', 'value' => $totalQty . ' pcs', 'color' => 'primary'],
                ['label' => 'Cash Refunds', 'value' => '৳ ' . number_format($cashRefund, 2), 'color' => 'danger'],
                ['label' => 'Wallet Credit Refunds', 'value' => '৳ ' . number_format($walletRefund, 2), 'color' => 'info'],
                ['label' => 'Total Approved Refunds', 'value' => '৳ ' . number_format($totalRefund, 2), 'color' => 'warning'],
            ],
            'filters'   => [
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date'],
                ['type' => 'select', 'name' => 'channel', 'label' => 'Channel', 'options' => ['dealer' => 'Dealer', 'pos' => 'POS', 'web' => 'Web']],
                ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']],
            ],
            'columns'   => ['Return No', 'Date', 'Channel', 'Party', 'Total Qty', 'Refund Type', 'Refund Amount', 'Status'],
            'rows'      => $rows,
            'csv_rows'  => $csvRows,
            'totals'    => ['Approved Totals', '', '', '', $totalQty . ' pcs', '', '৳ ' . number_format($totalRefund, 2), ''],
        ]);
    }

    /**
     * 5. Product Purchase & Vendor Payable Report
     */
    public function purchasesVendors(Request $request)
    {
        $query = InventoryPurchase::with(['vendor'])->latest('id');

        if ($request->filled('start_date')) {
            $query->whereDate('purchase_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('purchase_date', '<=', $request->end_date);
        }
        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $purchases = $query->get();

        $totalAmt = 0.0;
        $totalPaid = 0.0;
        $totalDue = 0.0;
        $rows = [];
        $csvRows = [];

        foreach ($purchases as $p) {
            $amt = (float) $p->total_amount;
            $paid = (float) $p->paid_amount;
            $due = (float) $p->due_amount;

            $totalAmt += $amt;
            $totalPaid += $paid;
            $totalDue += $due;

            $dateStr = $p->purchase_date ? Carbon::parse($p->purchase_date)->format('d M, Y') : '-';
            $vendorName = $p->vendor->name ?? 'N/A';

            $rows[] = [
                '<a href="' . route('admin.inventory-purchase.show', $p->id) . '" target="_blank" class="font-weight-bold text-primary">' . e($p->purchase_number) . '</a>',
                e($dateStr),
                e($vendorName),
                '<strong>৳ ' . number_format($amt, 2) . '</strong>',
                '<span class="text-success">৳ ' . number_format($paid, 2) . '</span>',
                '<span class="' . ($due > 0 ? 'text-danger font-weight-bold' : 'text-muted') . '">৳ ' . number_format($due, 2) . '</span>',
                '<span class="badge badge-light-' . ($due <= 0 ? 'success' : ($paid > 0 ? 'info' : 'warning')) . '">' . e(ucfirst((string) $p->status)) . '</span>',
            ];

            $csvRows[] = [
                $p->purchase_number,
                $dateStr,
                $vendorName,
                number_format($amt, 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format($due, 2, '.', ''),
                ucfirst((string) $p->status),
            ];
        }

        return $this->respondReport($request, [
            'slug'      => 'purchases_vendors',
            'title'     => 'Product Purchase & Vendor Due Report',
            'subtitle'  => 'Inventory purchases and vendor payable balances',
            'routeName' => 'admin.report.purchases-vendors',
            'cards'     => [
                ['label' => 'Total Purchases', 'value' => (string) $purchases->count(), 'color' => 'primary'],
                ['label' => 'Total Purchase Value', 'value' => '৳ ' . number_format($totalAmt, 2), 'color' => 'info'],
                ['label' => 'Total Paid to Vendors', 'value' => '৳ ' . number_format($totalPaid, 2), 'color' => 'success'],
                ['label' => 'Vendor Payable (Due)', 'value' => '৳ ' . number_format($totalDue, 2), 'color' => 'danger'],
            ],
            'filters'   => [
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date'],
                ['type' => 'select', 'name' => 'vendor_id', 'label' => 'Vendor', 'options' => Vendor::orderBy('name')->pluck('name', 'id')->toArray()],
            ],
            'columns'   => ['Purchase No', 'Date', 'Vendor', 'Total Amount', 'Paid', 'Due', 'Status'],
            'rows'      => $rows,
            'csv_rows'  => $csvRows,
            'totals'    => ['Total', '', '', '৳ ' . number_format($totalAmt, 2), '৳ ' . number_format($totalPaid, 2), '৳ ' . number_format($totalDue, 2), ''],
        ]);
    }

    /**
     * 6. Worker Production & Payment Summary Report
     */
    public function workerProductionPayout(Request $request)
    {
        $workerQuery = Worker::orderBy('name');
        if ($request->filled('worker_id')) {
            $workerQuery->where('id', $request->worker_id);
        }
        $workers = $workerQuery->get();

        $totalBodyQty = 0;
        $totalFinishQty = 0;
        $totalEarned = 0.0;
        $totalPaid = 0.0;
        $totalDue = 0.0;
        $rows = [];
        $csvRows = [];

        foreach ($workers as $w) {
            $invQuery = WorkerPayment::with(['manufacture.items'])->where('worker_id', $w->id);
            if ($request->filled('start_date')) {
                $invQuery->whereDate('date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $invQuery->whereDate('date', '<=', $request->end_date);
            }
            $invoices = $invQuery->get();

            $bodyQty = 0;
            $finishQty = 0;
            foreach ($invoices as $inv) {
                $qty = (int) ($inv->received_qty ?? 0);
                $m = $inv->manufacture;
                $firstItem = $m ? $m->items->first() : null;
                $type = strtolower((string) ($firstItem->part_type ?? ''));
                if (!$type && $m) {
                    $type = ((float) $m->body_total > 0) ? 'body' : 'finishing';
                }
                if (str_contains($type, 'body')) {
                    $bodyQty += $qty;
                } else {
                    $finishQty += $qty;
                }
            }

            $earned = (float) $invoices->sum('total_amount');
            $paid = (float) $invoices->sum('paid_amount');
            $due = (float) $invoices->sum('due_amount');

            $totalBodyQty += $bodyQty;
            $totalFinishQty += $finishQty;
            $totalEarned += $earned;
            $totalPaid += $paid;
            $totalDue += $due;

            $rows[] = [
                '<strong>' . e($w->name) . '</strong><br><small class="text-muted">' . e($w->phone ?? '-') . '</small>',
                (string) $invoices->count(),
                '<span class="badge badge-light-info">' . $bodyQty . ' pcs</span>',
                '<span class="badge badge-light-primary">' . $finishQty . ' pcs</span>',
                '<strong>৳ ' . number_format($earned, 2) . '</strong>',
                '<span class="text-success">৳ ' . number_format($paid, 2) . '</span>',
                '<strong class="' . ($due > 0 ? 'text-danger' : 'text-success') . '">৳ ' . number_format($due, 2) . '</strong>',
            ];

            $csvRows[] = [
                $w->name . ($w->phone ? " ({$w->phone})" : ''),
                $invoices->count(),
                $bodyQty,
                $finishQty,
                number_format($earned, 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format($due, 2, '.', ''),
            ];
        }

        return $this->respondReport($request, [
            'slug'      => 'worker_production_payout',
            'title'     => 'Worker Production & Payment Summary Report',
            'subtitle'  => 'Body Part vs Finishing Part output, earnings, payouts and remaining dues',
            'routeName' => 'admin.report.worker-production-payout',
            'cards'     => [
                ['label' => 'Body / Finishing Output', 'value' => $totalBodyQty . ' / ' . $totalFinishQty . ' pcs', 'color' => 'primary'],
                ['label' => 'Total Earned', 'value' => '৳ ' . number_format($totalEarned, 2), 'color' => 'info'],
                ['label' => 'Total Paid', 'value' => '৳ ' . number_format($totalPaid, 2), 'color' => 'success'],
                ['label' => 'Remaining Payable', 'value' => '৳ ' . number_format($totalDue, 2), 'color' => 'danger'],
            ],
            'filters'   => [
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date'],
                ['type' => 'select', 'name' => 'worker_id', 'label' => 'Worker', 'options' => Worker::orderBy('name')->pluck('name', 'id')->toArray()],
            ],
            'columns'   => ['Worker', 'Invoices', 'Body Part Qty', 'Finishing Part Qty', 'Total Earned', 'Total Paid', 'Balance Due'],
            'rows'      => $rows,
            'csv_rows'  => $csvRows,
            'totals'    => ['Total', '', $totalBodyQty . ' pcs', $totalFinishQty . ' pcs', '৳ ' . number_format($totalEarned, 2), '৳ ' . number_format($totalPaid, 2), '৳ ' . number_format($totalDue, 2)],
        ]);
    }

    /**
     * 7. Web Order Sales Report
     */
    public function webOrderSales(Request $request)
    {
        $query = WebOrder::with(['address'])->latest('id');

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->get();

        $totalSales = 0.0;
        $totalShipping = 0.0;
        $totalDiscount = 0.0;
        $rows = [];
        $csvRows = [];

        foreach ($orders as $o) {
            $total = (float) ($o->total ?? 0);
            $ship = (float) ($o->shipping_charge ?? 0);
            $disc = (float) ($o->discount ?? 0);

            if (strtolower((string) $o->status) !== 'cancelled') {
                $totalSales += $total;
                $totalShipping += $ship;
                $totalDiscount += $disc;
            }

            $dateStr = $o->created_at ? $o->created_at->format('d M, Y') : '-';
            $customerName = $o->address->name ?? ($o->address->full_name ?? 'Web Customer');
            $customerPhone = $o->address->phone ?? '';

            $rows[] = [
                '<strong>' . e($o->invoice_no ?? ('#' . $o->id)) . '</strong>',
                e($dateStr),
                e($customerName) . ($customerPhone ? '<br><small class="text-muted">' . e($customerPhone) . '</small>' : ''),
                e($o->payment_method ?? '-'),
                '৳ ' . number_format((float) ($o->subtotal ?? 0), 2),
                '৳ ' . number_format($disc, 2),
                '৳ ' . number_format($ship, 2),
                '<strong>৳ ' . number_format($total, 2) . '</strong>',
                '<span class="badge badge-light-primary">' . e(ucfirst((string) $o->status)) . '</span>',
            ];

            $csvRows[] = [
                $o->invoice_no ?? ('#' . $o->id),
                $dateStr,
                $customerName . ($customerPhone ? " ({$customerPhone})" : ''),
                $o->payment_method ?? '-',
                number_format((float) ($o->subtotal ?? 0), 2, '.', ''),
                number_format($disc, 2, '.', ''),
                number_format($ship, 2, '.', ''),
                number_format($total, 2, '.', ''),
                ucfirst((string) $o->status),
            ];
        }

        return $this->respondReport($request, [
            'slug'      => 'web_order_sales',
            'title'     => 'Web Order Sales Report',
            'subtitle'  => 'E-commerce website orders summary (non-cancelled totals)',
            'routeName' => 'admin.report.web-order-sales',
            'cards'     => [
                ['label' => 'Total Web Orders', 'value' => (string) $orders->count(), 'color' => 'primary'],
                ['label' => 'Total Web Sales', 'value' => '৳ ' . number_format($totalSales, 2), 'color' => 'success'],
                ['label' => 'Total Discounts', 'value' => '৳ ' . number_format($totalDiscount, 2), 'color' => 'warning'],
                ['label' => 'Shipping Collected', 'value' => '৳ ' . number_format($totalShipping, 2), 'color' => 'info'],
            ],
            'filters'   => [
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'End Date'],
                ['type' => 'select', 'name' => 'status', 'label' => 'Status', 'options' => ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']],
            ],
            'columns'   => ['Invoice No', 'Date', 'Customer', 'Method', 'Subtotal', 'Discount', 'Shipping', 'Grand Total', 'Status'],
            'rows'      => $rows,
            'csv_rows'  => $csvRows,
            'totals'    => ['Non-Cancelled Total', '', '', '', '', '৳ ' . number_format($totalDiscount, 2), '৳ ' . number_format($totalShipping, 2), '৳ ' . number_format($totalSales, 2), ''],
        ]);
    }

    /**
     * 8. Stock Valuation & Adjustment (Loss/Damage) Report
     */
    public function stockValuationAdjustment(Request $request)
    {
        $prodQuery = Product::with(['category'])->orderBy('name');
        if ($request->filled('category_id')) {
            $prodQuery->where('category_id', $request->category_id);
        }
        $products = $prodQuery->get();

        $adjQuery = StockAdjustment::with(['product'])->latest('id');
        if ($request->filled('start_date')) {
            $adjQuery->whereDate('adjustment_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $adjQuery->whereDate('adjustment_date', '<=', $request->end_date);
        }
        $adjustments = $adjQuery->get();

        $recipeCostCache = [];
        $totalStockUnits = 0;
        $totalStockValue = 0.0;
        $rows = [];
        $csvRows = [];

        foreach ($products as $p) {
            $qty = (int) ($p->stock ?? 0);
            $unitCost = $this->resolveProductUnitCost($p, $recipeCostCache);
            $val = round($qty * $unitCost, 2);

            $totalStockUnits += $qty;
            $totalStockValue += $val;

            $rows[] = [
                '<strong>' . e($p->name) . '</strong>',
                e($p->category->name ?? 'N/A'),
                $p->is_manufacturer ? '<span class="badge badge-light-primary">Manufacture</span>' : '<span class="badge badge-light-secondary">Regular</span>',
                '<strong>' . $qty . '</strong>',
                '৳ ' . number_format($unitCost, 2),
                '<strong class="text-primary">৳ ' . number_format($val, 2) . '</strong>',
            ];

            $csvRows[] = [
                $p->name,
                $p->category->name ?? 'N/A',
                $p->is_manufacturer ? 'Manufacture' : 'Regular',
                $qty,
                number_format($unitCost, 2, '.', ''),
                number_format($val, 2, '.', ''),
            ];
        }

        $adjIn = (int) $adjustments->where('type', 'addition')->sum('quantity');
        $adjOut = (int) $adjustments->where('type', '!=', 'addition')->sum('quantity');

        $adjRows = $adjustments->map(function ($a) {
            $dateStr = $a->adjustment_date ? Carbon::parse($a->adjustment_date)->format('d M, Y') : '-';
            $isAdd = $a->type === 'addition';
            return [
                e($dateStr),
                e($a->product->name ?? 'N/A'),
                '<span class="badge badge-light-' . ($isAdd ? 'success' : 'danger') . '">' . e(ucfirst((string) $a->type)) . '</span>',
                ($isAdd ? '+' : '-') . (int) $a->quantity,
                e($a->reason ?: '-'),
            ];
        })->toArray();

        return $this->respondReport($request, [
            'slug'            => 'stock_valuation_adjustment',
            'title'           => 'Stock Valuation & Adjustment Report',
            'subtitle'        => 'Inventory value computed via Cost Price (or Recipe Cost for Manufacture products)',
            'routeName'       => 'admin.report.stock-valuation-adjustment',
            'cards'           => [
                ['label' => 'Total Stock Units', 'value' => number_format($totalStockUnits) . ' pcs', 'color' => 'primary'],
                ['label' => 'Total Stock Valuation', 'value' => '৳ ' . number_format($totalStockValue, 2), 'color' => 'success'],
                ['label' => 'Adjustments Added', 'value' => '+' . $adjIn . ' pcs', 'color' => 'info'],
                ['label' => 'Adjustments Deducted/Loss', 'value' => '-' . $adjOut . ' pcs', 'color' => 'danger'],
            ],
            'filters'         => [
                ['type' => 'select', 'name' => 'category_id', 'label' => 'Category', 'options' => Category::where('status', 1)->orderBy('name')->pluck('name', 'id')->toArray()],
                ['type' => 'date', 'name' => 'start_date', 'label' => 'Adjustment Start Date'],
                ['type' => 'date', 'name' => 'end_date', 'label' => 'Adjustment End Date'],
            ],
            'secondary_title' => 'Stock Adjustments Log (Additions / Deductions / Loss)',
            'secondary_cols'  => ['Date', 'Product', 'Type', 'Qty', 'Reason'],
            'secondary_rows'  => $adjRows,
            'columns'         => ['Product', 'Category', 'Type', 'Stock Qty', 'Unit Cost', 'Stock Value'],
            'rows'            => $rows,
            'csv_rows'        => $csvRows,
            'totals'          => ['Total Inventory Valuation', '', '', number_format($totalStockUnits) . ' pcs', '', '৳ ' . number_format($totalStockValue, 2)],
        ]);
    }
}
