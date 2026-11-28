<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\CustomOrder;
use App\Models\PosOrder;
use App\Models\Purchase;
use App\Models\Product;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;


class ReportController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $reportMethods = [
            'customOrderReport',
            'posOrderReport',
            'customProfitLossReport',
            'exportCustomProfitLossExcel',
            'exportCustomProfitLossPdf',
            'posProfitLossReport',
            'exportPosProfitLossExcel',
            'exportPosProfitLossPdf',
            'exportCustomSalesExcel',
            'exportCustomSalesPdf',
            'exportPosSalesExcel',
            'exportPosSalesPdf',
            'productStockReport',
            'exportProductStockExcel',
            'exportProductStockPdf',
            'manufactureReport',
        ];

        $this->authorizeAdminModule('report', [
            'report.list' => $reportMethods,
        ]);
    }

    /**
     * Custom Order Sales Report
     */
    public function customOrderReport(Request $request)
    {
        if ($request->ajax()) {
            $query = CustomOrder::with('customer')->latest();

            if ($request->filled('start_date')) {
                $query->whereDate('order_date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('order_date', '<=', $request->end_date);
            }

            if ($request->order_number) {
                $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
            }

            if ($request->status) {
                $query->where('status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('customer_info', function($r) {
                    return $r->customer ? '<strong>'.e($r->customer->name).'</strong><br><small>'.e($r->customer->phone).'</small>' : '-';
                })
                ->addColumn('financials', function($r) {
                    return 'Total: ৳'.number_format($r->grand_total, 2).'<br>'.
                           'Paid: ৳'.number_format($r->paid, 2).'<br>'.
                           'Due: ৳'.number_format($r->due, 2);
                })
                ->addColumn('status', function($r) {
                    $class = [
                        'pending' => 'warning',
                        'order_confirm' => 'info',
                        'delivered' => 'success',
                        'cancelled' => 'danger'
                    ][$r->status] ?? 'primary';
                    return '<span class="badge badge-light-'.$class.' text-uppercase">'.e(str_replace('_', ' ', $r->status)).'</span>';
                })
                ->addColumn('date', fn($r) => $r->order_date ? $r->order_date->format('d M, Y') : '-')
                ->rawColumns(['customer_info', 'financials', 'status'])
                ->make(true);
        }
        return view('admin.report.custom_order_report');
    }

    /**
     * Resolve effective unit cost for a POS order item (uses cost_price, falling back to recipe cost for manufacture products).
     */
    protected function calculatePosOrderCost(PosOrder $order, array &$recipeCostCache = []): float
    {
        $totalCost = 0.0;
        $calculator = null;

        foreach ($order->items as $item) {
            $product = $item->product;
            $unitCost = (float) ($product->cost_price ?? 0);

            if ($unitCost <= 0 && $product && $product->is_manufacturer) {
                $pid = (int) $product->id;
                if (!array_key_exists($pid, $recipeCostCache)) {
                    try {
                        $calculator = $calculator ?? app(\App\Services\ProductPriceCalculator::class);
                        $calc = $calculator->calculate($pid, null);
                        $recipeCostCache[$pid] = (float) ($calc['total_cost_price'] ?? 0);
                    } catch (\Throwable $e) {
                        $recipeCostCache[$pid] = 0.0;
                    }
                }
                $unitCost = $recipeCostCache[$pid];
            }

            $totalCost += $unitCost * (float) $item->quantity;
        }

        return round($totalCost, 2);
    }

    /**
     * POS Order Sales Report
     */
    public function posOrderReport(Request $request)
    {
        if ($request->ajax()) {
            $query = PosOrder::with('customer')->select('pos_orders.*')->latest('pos_orders.id');

            if ($request->filled('start_date')) {
                $query->whereDate('pos_orders.order_date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('pos_orders.order_date', '<=', $request->end_date);
            }

            if ($request->order_number) {
                $query->where('pos_orders.order_number', 'LIKE', '%' . $request->order_number . '%');
            }

            if ($request->status) {
                $query->where('pos_orders.order_status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('customer_info', function($r) {
                    return $r->customer ? '<strong>'.e($r->customer->name).'</strong><br><small>'.e($r->customer->phone).'</small>' : 'Walk-in';
                })
                ->addColumn('financials', function($r) {
                    $disc = (float) ($r->discount_amount ?? 0) + (float) ($r->promotional_discount ?? 0);
                    $discInfo = $disc > 0 ? 'Disc: -৳'.number_format($disc, 2).'<br>' : '';
                    return 'Payable: ৳'.number_format($r->payable_amount, 2).'<br>'.
                           $discInfo .
                           'Paid: ৳'.number_format($r->paid_amount, 2).'<br>'.
                           'Due: ৳'.number_format($r->due_amount, 2);
                })
                ->addColumn('order_status', function($r) {
                    $class = [
                        'completed' => 'success',
                        'cancelled' => 'danger'
                    ][$r->order_status] ?? 'primary';
                    return '<span class="badge badge-light-'.$class.' text-uppercase">'.e($r->order_status).'</span>';
                })
                ->addColumn('date', fn($r) => date('d M, Y', strtotime($r->order_date)))
                ->rawColumns(['customer_info', 'financials', 'order_status'])
                ->make(true);
        }
        return view('admin.report.pos_order_report');
    }

    /**
     * Custom Order Profit/Loss Report
     */
    public function customProfitLossReport(Request $request)
    {
        if ($request->ajax()) {
            $query = CustomOrder::with(['customer', 'purchases'])->latest();

            if ($request->start_date && $request->end_date) {
                $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
            }

            $query->where('status', 'delivered');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('revenue', fn($r) => $r->grand_total)
                ->addColumn('cost', function($r) {
                    return $r->purchases->sum('grand_total');
                })
                ->addColumn('profit', function($r) {
                    $cost = $r->purchases->sum('grand_total');
                    $profit = $r->grand_total - $cost;
                    $class = $profit >= 0 ? 'text-success' : 'text-danger';
                    return '<span class="'.$class.' font-weight-bold">৳'.number_format($profit, 2).'</span>';
                })
                ->addColumn('date', fn($r) => $r->order_date->format('d M, Y'))
                ->rawColumns(['profit'])
                ->make(true);
        }
        return view('admin.report.custom_profit_loss');
    }

    /**
     * Export Custom Order Profit/Loss to Excel
     */
    public function exportCustomProfitLossExcel(Request $request)
    {
        $fileName = 'custom_profit_loss_' . date('Y-m-d') . '.csv';
        $query = CustomOrder::with(['customer', 'purchases'])->latest();
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }
        $query->where('status', 'delivered');
        $orders = $query->get();

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('Order ID', 'Date', 'Revenue', 'Cost', 'Profit/Loss');

        $callback = function() use($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($orders as $order) {
                $cost = $order->purchases->sum('grand_total');
                fputcsv($file, array(
                    $order->order_number,
                    $order->order_date->format('Y-m-d'),
                    $order->grand_total,
                    $cost,
                    $order->grand_total - $cost
                ));
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export Custom Order Profit/Loss to PDF
     */
    public function exportCustomProfitLossPdf(Request $request)
    {
        $query = CustomOrder::with(['customer', 'purchases'])->latest();
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }
        $query->where('status', 'delivered');
        $orders = $query->get();
        $pdf = Pdf::loadView('admin.report.pdf.custom_profit_loss_pdf', compact('orders'));
        return $pdf->download('custom_profit_loss_' . date('Y-m-d') . '.pdf');
    }

    /**
     * POS Order Profit/Loss Report
     */
    public function posProfitLossReport(Request $request)
    {
        if ($request->ajax()) {
            $query = PosOrder::with(['items.product'])->select('pos_orders.*')->latest('pos_orders.id');

            if ($request->filled('start_date')) {
                $query->whereDate('pos_orders.order_date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('pos_orders.order_date', '<=', $request->end_date);
            }

            $query->where('pos_orders.order_status', 'completed');

            $recipeCostCache = [];

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('revenue', fn($r) => (float) $r->payable_amount)
                ->addColumn('cost', function($r) use (&$recipeCostCache) {
                    return $this->calculatePosOrderCost($r, $recipeCostCache);
                })
                ->addColumn('profit', function($r) use (&$recipeCostCache) {
                    $total_cost = $this->calculatePosOrderCost($r, $recipeCostCache);
                    $profit = round((float) $r->payable_amount - $total_cost, 2);
                    $class = $profit >= 0 ? 'text-success' : 'text-danger';
                    return '<span class="'.$class.' font-weight-bold">৳'.number_format($profit, 2).'</span>';
                })
                ->addColumn('date', fn($r) => date('d M, Y', strtotime($r->order_date)))
                ->rawColumns(['profit'])
                ->make(true);
        }
        return view('admin.report.pos_profit_loss');
    }

    /**
     * Export POS Order Profit/Loss to Excel
     */
    public function exportPosProfitLossExcel(Request $request)
    {
        $fileName = 'pos_profit_loss_' . date('Y-m-d') . '.csv';
        $query = PosOrder::with(['items.product'])->latest('id');
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        $query->where('order_status', 'completed');
        $orders = $query->get();

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('Order ID', 'Date', 'Revenue (Net Payable)', 'Cost', 'Profit/Loss');

        $callback = function() use($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $recipeCostCache = [];
            foreach ($orders as $order) {
                $total_cost = $this->calculatePosOrderCost($order, $recipeCostCache);
                $revenue = (float) $order->payable_amount;
                fputcsv($file, array(
                    $order->order_number,
                    date('Y-m-d', strtotime($order->order_date)),
                    $revenue,
                    $total_cost,
                    round($revenue - $total_cost, 2)
                ));
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export POS Order Profit/Loss to PDF
     */
    public function exportPosProfitLossPdf(Request $request)
    {
        $query = PosOrder::with(['items.product'])->latest('id');
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        $query->where('order_status', 'completed');
        $orders = $query->get();

        $recipeCostCache = [];
        foreach ($orders as $order) {
            $order->computed_cost = $this->calculatePosOrderCost($order, $recipeCostCache);
        }

        $pdf = Pdf::loadView('admin.report.pdf.pos_profit_loss_pdf', compact('orders'));
        return $pdf->download('pos_profit_loss_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export Custom Order Sales to CSV
     */
    public function exportCustomSalesExcel(Request $request)
    {
        $fileName = 'custom_sales_' . date('Y-m-d') . '.csv';
        $query = CustomOrder::with('customer')->latest();
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }
        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        $orders = $query->get();

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('Order ID', 'Date', 'Customer', 'Grand Total', 'Paid', 'Due', 'Status');

        $callback = function() use($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($orders as $order) {
                fputcsv($file, array(
                    $order->order_number,
                    $order->order_date->format('Y-m-d'),
                    $order->customer->name ?? 'N/A',
                    $order->grand_total,
                    $order->paid,
                    $order->due,
                    $order->status
                ));
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export Custom Order Sales to PDF
     */
    public function exportCustomSalesPdf(Request $request)
    {
        $query = CustomOrder::with('customer')->latest();
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }
        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        $orders = $query->get();

        $pdf = Pdf::loadView('admin.report.pdf.custom_order_sales_pdf', compact('orders'));
        return $pdf->download('custom_sales_report_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export POS Sales to CSV
     */
    public function exportPosSalesExcel(Request $request)
    {
        $fileName = 'pos_sales_' . date('Y-m-d') . '.csv';
        $query = PosOrder::with('customer')->latest('id');
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->status) {
            $query->where('order_status', $request->status);
        }
        $orders = $query->get();

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('Order ID', 'Date', 'Customer', 'Gross Subtotal', 'Discount', 'Payable Amount', 'Paid', 'Due', 'Status');

        $callback = function() use($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($orders as $order) {
                $disc = round((float) ($order->discount_amount ?? 0) + (float) ($order->promotional_discount ?? 0), 2);
                fputcsv($file, array(
                    $order->order_number,
                    date('Y-m-d', strtotime($order->order_date)),
                    $order->customer->name ?? 'Walk-in',
                    $order->total_amount,
                    $disc,
                    $order->payable_amount,
                    $order->paid_amount,
                    $order->due_amount,
                    $order->order_status
                ));
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export POS Sales to PDF
     */
    public function exportPosSalesPdf(Request $request)
    {
        $query = PosOrder::with('customer')->latest('id');
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->status) {
            $query->where('order_status', $request->status);
        }
        $orders = $query->get();

        $pdf = Pdf::loadView('admin.report.pdf.pos_order_sales_pdf', compact('orders'));
        return $pdf->download('pos_sales_report_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Product Stock Report
     */
    public function productStockReport(Request $request)
    {
        if ($request->ajax()) {
            $query = Product::with(['category', 'subCategory'])->latest();

            if ($request->name) {
                $query->where('name', 'LIKE', '%' . $request->name . '%');
            }
            if ($request->category_id) {
                $query->where('category_id', $request->category_id);
            }
            if ($request->sub_category_id) {
                $query->where('sub_category_id', $request->sub_category_id);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('category_name', fn($r) => $r->category->name ?? '-')
                ->addColumn('sub_category_name', fn($r) => $r->subCategory->name ?? '-')
                ->addColumn('stock_status', function($r) {
                    $qty = (int) ($r->stock ?? 0);
                    if ($r->is_manufacturer) {
                        return '<span class="badge badge-light-primary">Manufacture</span><br><small class="text-muted font-weight-bold">Stock: ' . $qty . '</small>';
                    }
                    if ($qty <= 0) {
                        return '<span class="badge badge-light-danger">Out of Stock (0)</span>';
                    } elseif ($qty <= 10) {
                        return '<span class="badge badge-light-warning">Low Stock (' . $qty . ')</span>';
                    }
                    return '<span class="badge badge-light-success">In Stock (' . $qty . ')</span>';
                })
                ->rawColumns(['stock_status'])
                ->make(true);
        }
        $categories = Category::where('status', 1)->get();
        return view('admin.report.product_stock', compact('categories'));
    }

    /**
     * Export Product Stock to Excel
     */
    public function exportProductStockExcel(Request $request)
    {
        $fileName = 'product_stock_' . date('Y-m-d') . '.csv';
        $query = Product::with(['category', 'subCategory'])->latest();
        
        if ($request->name) {
            $query->where('name', 'LIKE', '%' . $request->name . '%');
        }
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->sub_category_id) {
            $query->where('sub_category_id', $request->sub_category_id);
        }
        
        $products = $query->get();

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('Product Name', 'Category', 'Sub Category', 'Buy Price', 'Sale Price', 'Current Stock');

        $callback = function() use($products, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($products as $product) {
                fputcsv($file, array(
                    $product->name,
                    $product->category->name ?? 'N/A',
                    $product->subCategory->name ?? 'N/A',
                    $product->cost_price,
                    $product->selling_price,
                    $product->stock
                ));
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export Product Stock to PDF
     */
    public function exportProductStockPdf(Request $request)
    {
        $query = Product::with(['category', 'subCategory'])->latest();
        
        if ($request->name) {
            $query->where('name', 'LIKE', '%' . $request->name . '%');
        }
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->sub_category_id) {
            $query->where('sub_category_id', $request->sub_category_id);
        }
        
        $products = $query->get();
        $pdf = Pdf::loadView('admin.report.pdf.product_stock_pdf', compact('products'));
        return $pdf->download('product_stock_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Manufacture Report
     */
    public function manufactureReport(Request $request)
    {
        if ($request->ajax()) {
            $query = \App\Models\Manufacture::with(['product', 'dealer', 'items.product'])->latest();

            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }
            if ($request->filled('product_id')) {
                $pid = (int) $request->product_id;
                $query->where(function ($q) use ($pid) {
                    $q->where('product_id', $pid)
                      ->orWhereHas('items', fn($iq) => $iq->where('product_id', $pid));
                });
            }
            if ($request->filled('dealer_id')) {
                $query->where('dealer_id', $request->dealer_id);
            }
            if ($request->status !== null && $request->status !== '') {
                $query->where('status', (int) $request->status);
            } elseif ($request->is_confirm !== null && $request->is_confirm !== '') {
                $query->where('is_confirm', $request->is_confirm);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('product_name', function ($r) {
                    if ($r->product) {
                        return e($r->product->name);
                    }
                    $first = $r->items->first();
                    return $first && $first->product ? e($first->product->name) : 'N/A';
                })
                ->addColumn('dealer_name', fn($r) => e($r->dealer->name ?? ($r->dealer_name ?: 'N/A')))
                ->addColumn('status', function($r) {
                    if ((int) $r->status === 2) {
                        return '<span class="badge badge-light-info">Completed</span>';
                    }
                    if ((int) $r->status === 1 || $r->is_confirm) {
                        return '<span class="badge badge-light-success">Confirmed</span>';
                    }
                    return '<span class="badge badge-light-warning">Pending</span>';
                })
                ->addColumn('date', fn($r) => $r->created_at ? $r->created_at->format('d M, Y') : '-')
                ->rawColumns(['status'])
                ->make(true);
        }

        $products = \App\Models\Product::where('status', 1)->get();
        $dealers = \App\Models\Dealer::where('status', 1)->get();
        return view('admin.report.manufacture_report', compact('products', 'dealers'));
    }
}
