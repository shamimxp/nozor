<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Deletion\SoftDeleteService;
use App\Services\OrderActivityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PosOrderController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'pos_order';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('pos_order');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = PosOrder::with('customer')->latest();

            if ($request->order_number) {
                $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
            }
            if ($request->start_date && $request->end_date) {
                $query->whereBetween(DB::raw('DATE(order_date)'), [$request->start_date, $request->end_date]);
            }
            if ($request->status) {
                $query->where('order_status', $request->status);
            }

            $orders = $query->get();
            return DataTables::of($orders)
                ->addIndexColumn()
                ->addColumn('order_info', function($r) {
                    return '<strong>Order No:</strong> ' . $r->order_number . '<br>' .
                           '<strong>Date:</strong> ' . date('d M, Y', strtotime($r->order_date));
                })
                ->addColumn('customer_info', function($r) {
                    if ($r->customer) {
                        return '<strong> Name: ' . $r->customer->name . '</strong><br>' .
                               '<small> Phone: ' . $r->customer->phone . '</small>';
                    }
                    return '<span class="badge badge-light-secondary">Walk-in Customer</span>';
                })
                ->addColumn('payment_summary', function($r) {
                   return 'Total: ৳' . number_format($r->total_amount, 2) . '<br>' .
                            '<span class="text-success">Paid: ৳' . number_format($r->paid_amount, 2) . '</span><br>' .
                            '<small class="' . ($r->due_amount > 0 ? 'text-danger' : 'text-success') . '">
                                    Due: ৳' . number_format($r->due_amount, 2) . '
                                </small>';
                })
                ->addColumn('status', function($r) {
                    $status_class = [
                        'completed' => 'success',
                        'pending' => 'warning',
                        'cancelled' => 'danger'
                    ][$r->order_status] ?? 'info';

                    return '<span class="badge badge-light-' . $status_class . ' text-uppercase">' . $r->order_status . '</span>';
                })
                ->addColumn('action', function($r) {
                    $btn = '<div class="d-flex align-items-center">';
                    $btn .= perm_html('pos_order.show', '<a href="' . route('admin.pos-order.show', $r->id) . '" class="btn btn-sm btn-info mr-50" title="View"><i data-feather="eye"></i></a>');
                    $btn .= perm_html('pos_order.show', '<button type="button" class="btn btn-sm btn-outline-primary mr-50 view-order-history" data-order-id="' . $r->id . '" data-order-type="pos_order" data-order-number="' . $r->order_number . '" title="View History"><i data-feather="clock"></i></button>');
                    $btn .= perm_html('pos_order.show', '<a href="' . route('admin.pos-order.export-pdf', $r->id) . '" class="btn btn-sm btn-secondary mr-50" title="Download PDF"><i data-feather="download"></i></a>');
                    if ($r->order_status === 'pending') {
                        $btn .= '<a href="javascript:void(0)" data-id="' . $r->id . '" class="btn btn-sm btn-warning mr-50 cancelOrder" title="Cancel Order"><i data-feather="x-circle"></i></a>';
                    }
                    $btn .= perm_html('pos_order.delete', '<a href="javascript:void(0)" data-id="' . $r->id . '" class="btn btn-sm btn-danger deleteOrder" title="Delete"><i data-feather="trash"></i></a>');
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['order_info', 'customer_info', 'payment_summary', 'status', 'action'])
                ->make(true);
        }
        return view('admin.pos-order.index');
    }

    public function dueList(Request $request)
    {
        if ($request->ajax()) {
            $orders = PosOrder::with('customer')->where('due_amount', '>', 0)->where('order_status', '!=', 'cancelled')->latest()->get();
            return DataTables::of($orders)
                ->addIndexColumn()
                ->addColumn('order_info', function($r) {
                    return '<strong>' . $r->order_number . '</strong><br>' .
                           '<small>' . date('d M, Y', strtotime($r->order_date)) . '</small>';
                })
                ->addColumn('customer_info', function($r) {
                    return $r->customer ? '<strong>' . $r->customer->name . '</strong><br><small>' . $r->customer->phone . '</small>' : '<span class="text-muted">Walk-in</span>';
                })
                ->addColumn('financials', function($r) {
                    return '<strong class="text-danger">Due: ৳' . number_format($r->due_amount, 2) . '</strong>';
                })
                ->addColumn('action', function($r) {
                    $customerId = $r->customer_id ?? '';
                    $customerName = $r->customer->name ?? 'Walk-in';
                    $btn = '<div class="d-inline-flex align-items-center">';
                    $btn .= perm_html('pos_order.show', '<a href="' . route('admin.pos-order.show', $r->id) . '" class="btn btn-sm btn-info mr-25">View</a>');
                    $btn .= perm_html('pos_order.show', '<button type="button" class="btn btn-sm btn-outline-primary mr-25 view-order-history" data-order-id="' . $r->id . '" data-order-type="pos_order" data-order-number="' . $r->order_number . '" title="View History"><i data-feather="clock"></i></button>');
                    $btn .= perm_html('pos_order.create', '<button type="button" class="btn btn-sm btn-success payBtn ml-25"
                                data-id="'.$r->id.'"
                                data-customer-id="'.$customerId.'"
                                data-customer-name="'.$customerName.'"
                                data-order-number="'.$r->order_number.'"
                                data-due="'.$r->due_amount.'"
                                data-type="POSOrder">Pay</button>');
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['order_info', 'customer_info', 'financials', 'action'])
                ->make(true);
        }
        return view('admin.pos-order.due_list');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'total_amount' => 'required|numeric',
            'payable_amount' => 'required|numeric',
        ], [
            'customer_id.required' => 'Customer selection is required.',
            'customer_id.exists' => 'The selected customer is invalid.',
        ]);

        try {
            DB::beginTransaction();

            $stockService = app(\App\Services\StockService::class);
            $stockErrors = $stockService->validateAvailability($request->items);
            if (!empty($stockErrors)) {
                return response()->json([
                    'success' => false,
                    'message' => implode(' ', $stockErrors)
                ], 422);
            }

            $promoService = app(\App\Services\PromotionalDiscountService::class);
            $promoCalc = $promoService->calculateForItems(collect($request->items)->map(function ($item) {
                return [
                    'product_id' => $item['id'] ?? $item['product_id'] ?? 0,
                    'quantity' => $item['quantity'] ?? 0,
                    'unit_price' => $item['price'] ?? 0,
                ];
            })->all());

            $promotionalDiscount = (float) $promoCalc['total'];
            $productAndExtraDiscount = (float) ($request->discount_amount ?? 0);
            $subtotal = (float) $request->total_amount;
            $payableAmount = max(0, round($subtotal - $productAndExtraDiscount - $promotionalDiscount, 2));
            $paidAmount = (float) ($request->paid_amount ?? 0);
            $dueAmount = max(0, round($payableAmount - $paidAmount, 2));

            $order = PosOrder::create([
                'order_number' => PosOrder::generateOrderNumber(),
                'customer_id' => $request->customer_id,
                'total_amount' => $subtotal,
                'discount_amount' => $productAndExtraDiscount,
                'promotional_discount' => $promotionalDiscount,
                'payable_amount' => $payableAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_method' => $request->payment_method ?? 'Cash',
                'payment_status' => ($dueAmount <= 0) ? 'paid' : ($paidAmount > 0 ? 'partial' : 'due'),
                'order_status' => 'completed',
                'note' => $request->note,
                'staff_note' => $request->staff_note,
                'created_by' => auth('admin')->id(),
                'order_date' => now(),
            ]);

            foreach ($request->items as $item) {
                $catalogDiscount = 0;
                $qty = (float) ($item['quantity'] ?? 0);
                $price = (float) ($item['price'] ?? 0);
                $dtype = $item['discountType'] ?? null;
                $damount = (float) ($item['discountAmount'] ?? 0);
                if ($dtype === 'percentage' || $dtype === 'percent') {
                    $catalogDiscount = round(($price * $qty) * ($damount / 100), 2);
                } else {
                    $catalogDiscount = round($damount * $qty, 2);
                }

                PosOrderItem::create([
                    'pos_order_id' => $order->id,
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'unit_price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $price * $qty,
                    'discount' => $catalogDiscount,
                ]);

                // Update product stock via StockService
                $stockService->recordOut(
                    $item['id'],
                    (float) $item['quantity'],
                    'pos_order',
                    $order->id,
                    $order->order_number,
                    "POS sale order: {$order->order_number}",
                    auth('admin')->id() ?? auth()->id(),
                    false
                );
            }

            // Log Order Creation Activity
            OrderActivityService::logCreated(
                order: $order,
                remarks: $request->staff_note ?: $request->note,
                properties: [
                    'total_amount'   => (float)$order->total_amount,
                    'payable_amount' => (float)$order->payable_amount,
                    'paid_amount'    => (float)$order->paid_amount,
                    'due_amount'     => (float)$order->due_amount,
                    'payment_method' => $order->payment_method,
                    'items_count'    => count($request->items),
                ]
            );

            if ($order->paid_amount > 0) {
                OrderActivityService::logPayment(
                    order: $order,
                    amount: $order->paid_amount,
                    method: $order->payment_method ?? 'Cash',
                    remarks: 'Initial payment recorded during POS checkout.'
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => $order->id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to place order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $order = PosOrder::with(['customer', 'items.product', 'creator'])->findOrFail($id);
        return view('admin.pos-order.show', compact('order'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }

    /**
     * POS Order Analysis/Report
     */
    public function analysis()
    {
        $currentMonth = now()->month;
        $currentYear = now()->year;

        $query = PosOrder::whereMonth('order_date', $currentMonth)
                         ->whereYear('order_date', $currentYear);

        $total_sales = (clone $query)->sum('total_amount');
        $total_paid = (clone $query)->sum('paid_amount');
        $total_due = (clone $query)->sum('due_amount');
        $total_orders = (clone $query)->count();
        
        $recent_orders = PosOrder::with('customer')
                         ->whereMonth('order_date', $currentMonth)
                         ->whereYear('order_date', $currentYear)
                         ->latest()
                         ->limit(10)
                         ->get();

        return view('admin.pos-order.analysis', compact('total_sales', 'total_paid', 'total_due', 'total_orders', 'recent_orders'));
    }

    /**
     * Cancel POS Order
     */
    public function cancel(string $id)
    {
        try {
            DB::beginTransaction();
            $order = PosOrder::with('items')->findOrFail($id);

            if ($order->order_status == 'cancelled') {
                return response()->json(['success' => false, 'message' => 'Order is already cancelled.']);
            }

            // Restore product stock via StockService
            $stockService = app(\App\Services\StockService::class);
            foreach ($order->items as $item) {
                $stockService->recordReversal(
                    $item->product_id,
                    (float) $item->quantity,
                    'pos_order',
                    $order->id,
                    $order->order_number,
                    "POS order cancelled - stock restored: {$order->order_number}",
                    auth('admin')->id() ?? auth()->id()
                );
            }

            $oldStatus = $order->order_status;
            $order->update(['order_status' => 'cancelled']);

            OrderActivityService::logCancellation(
                order: $order,
                reason: 'Order cancelled by staff - inventory restored.'
            );

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Order cancelled successfully and stock restored.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Something went wrong.']);
        }
    }

    /**
     * Export POS Order PDF
     */
    public function exportPdf($id)
    {
        $order = PosOrder::with(['customer', 'items.product', 'creator'])->findOrFail($id);
        $pdf = Pdf::loadView('admin.pos-order.pdf', compact('order'));
        return $pdf->download('POS-Invoice-' . $order->order_number . '.pdf');
    }

    public function exportListPdf(Request $request)
    {
        $query = PosOrder::with('customer')->latest();

        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->start_date && $request->end_date) {
            $query->whereBetween(DB::raw('DATE(order_date)'), [$request->start_date, $request->end_date]);
        }
        if ($request->status) {
            $query->where('order_status', $request->status);
        }

        $orders = $query->get();

        $pdf = Pdf::loadView('admin.pos-order.list_pdf', compact('orders'))
            ->setPaper('a4', 'landscape');
        return $pdf->download('pos_orders_' . date('Y-m-d') . '.pdf');
    }

    public function exportListExcel(Request $request)
    {
        $fileName = 'pos_orders_' . date('Y-m-d') . '.csv';
        $query = PosOrder::with('customer')->latest();

        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->start_date && $request->end_date) {
            $query->whereBetween(DB::raw('DATE(order_date)'), [$request->start_date, $request->end_date]);
        }
        if ($request->status) {
            $query->where('order_status', $request->status);
        }

        $orders = $query->get();

        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=' . $fileName,
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = [
            'Order No', 'Date', 'Customer Name', 'Customer Phone', 
            'Total Amount', 'Discount', 'Payable Amount', 'Paid Amount', 'Due Amount', 'Status'
        ];

        $callback = function () use ($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($orders as $o) {
                fputcsv($file, [
                    $o->order_number,
                    \Carbon\Carbon::parse($o->order_date)->format('Y-m-d'),
                    $o->customer->name ?? 'Walk-in',
                    $o->customer->phone ?? 'N/A',
                    $o->total_amount,
                    $o->discount_amount,
                    $o->payable_amount,
                    $o->paid_amount,
                    $o->due_amount,
                    strtoupper($o->order_status),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
