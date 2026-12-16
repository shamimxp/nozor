<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Collection;
use App\Models\ReturnOrderItem;
use App\Services\Deletion\RestoreService;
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
        $this->authorizeAdminModule('pos_order', [
            'pos_order.list' => ['exportListExcel', 'exportListPdf', 'analysis', 'dueList'],
            'pos_order.show' => ['exportPdf'],
            'pos_order.edit' => ['cancel'],
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = PosOrder::with('customer')->select('pos_orders.*')->latest('pos_orders.id');

            if ($request->order_number) {
                $query->where('pos_orders.order_number', 'LIKE', '%' . $request->order_number . '%');
            }
            if ($request->start_date && $request->end_date) {
                $query->whereBetween(DB::raw('DATE(pos_orders.order_date)'), [$request->start_date, $request->end_date]);
            }
            if ($request->status) {
                $query->where('pos_orders.order_status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('order_info', function($r) {
                    return '<strong>Order No:</strong> ' . e($r->order_number) . '<br>' .
                           '<strong>Date:</strong> ' . date('d M, Y', strtotime($r->order_date));
                })
                ->addColumn('customer_info', function($r) {
                    if ($r->customer) {
                        return '<strong> Name: ' . e($r->customer->name) . '</strong><br>' .
                               '<small> Phone: ' . e($r->customer->phone) . '</small>';
                    }
                    return '<span class="badge badge-light-secondary">Walk-in Customer</span>';
                })
                ->addColumn('payment_summary', function($r) {
                    $totalDisc = (float) ($r->discount_amount ?? 0) + (float) ($r->promotional_discount ?? 0);
                    $discLine = $totalDisc > 0
                        ? '<small class="text-muted d-block">Gross: ৳' . number_format($r->total_amount, 2) . ' | Disc: -৳' . number_format($totalDisc, 2) . '</small>'
                        : '';
                    return '<strong>Payable: ৳' . number_format($r->payable_amount, 2) . '</strong><br>' .
                            $discLine .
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

                    return '<span class="badge badge-light-' . $status_class . ' text-uppercase">' . e($r->order_status) . '</span>';
                })
                ->addColumn('action', function($r) {
                    $btn = '<div class="d-flex align-items-center">';
                    $btn .= perm_html('pos_order.show', '<a href="' . route('admin.pos-order.show', $r->id) . '" class="btn btn-sm btn-info mr-50" title="View"><i data-feather="eye"></i></a>');
                    $btn .= perm_html('pos_order.show', '<button type="button" class="btn btn-sm btn-outline-primary mr-50 view-order-history" data-order-id="' . $r->id . '" data-order-type="pos_order" data-order-number="' . e($r->order_number) . '" title="View History"><i data-feather="clock"></i></button>');
                    $btn .= perm_html('pos_order.show', '<a href="' . route('admin.pos-order.export-pdf', $r->id) . '" class="btn btn-sm btn-secondary mr-50" title="Download PDF"><i data-feather="download"></i></a>');
                    if ($r->order_status !== 'cancelled') {
                        $btn .= perm_html('pos_order.delete', '<a href="javascript:void(0)" data-id="' . $r->id . '" class="btn btn-sm btn-warning mr-50 cancelOrder" title="Cancel Order"><i data-feather="x-circle"></i></a>');
                    }
                    $btn .= perm_html('pos_order.delete', '<a href="javascript:void(0)" data-id="' . $r->id . '" class="btn btn-sm btn-danger deleteOrder" title="Delete"><i data-feather="trash"></i></a>');
                    $btn .= '</div>';
                    return $btn;
                })
                ->filterColumn('customer.name', function ($q, $keyword) {
                    $q->whereHas('customer', function ($sub) use ($keyword) {
                        $sub->where('name', 'like', "%{$keyword}%")
                            ->orWhere('phone', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['order_info', 'customer_info', 'payment_summary', 'status', 'action'])
                ->make(true);
        }
        return view('admin.pos-order.index');
    }

    public function dueList(Request $request)
    {
        if ($request->ajax()) {
            $query = PosOrder::with('customer')
                ->select('pos_orders.*')
                ->where('pos_orders.due_amount', '>', 0)
                ->where('pos_orders.order_status', '!=', 'cancelled')
                ->latest('pos_orders.id');

            return DataTables::of($query)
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
                ->filterColumn('customer.name', function ($q, $keyword) {
                    $q->whereHas('customer', function ($sub) use ($keyword) {
                        $sub->where('name', 'like', "%{$keyword}%")
                            ->orWhere('phone', 'like', "%{$keyword}%");
                    });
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
            })->all(), now());

            $promotionalDiscount = (float) $promoCalc['total'];

            $computedSubtotal = 0.0;
            $computedProductDiscount = 0.0;
            $preparedItems = [];

            foreach ($request->items as $itemIndex => $item) {
                $qty = max(1, (float) ($item['quantity'] ?? 1));
                $price = max(0, (float) ($item['price'] ?? 0));
                $lineGross = round($price * $qty, 2);

                $dtype = strtolower((string) ($item['discountType'] ?? 'fixed'));
                $damount = max(0, (float) ($item['discountAmount'] ?? 0));

                if ($dtype === 'percentage' || $dtype === 'percent') {
                    $pct = min(100, $damount);
                    $lineDiscount = round($lineGross * ($pct / 100), 2);
                } else {
                    $lineDiscount = round($damount, 2);
                }

                $lineDiscount = min($lineGross, max(0, $lineDiscount));
                $lineNetSubtotal = round($lineGross - $lineDiscount, 2);

                $computedSubtotal += $lineGross;
                $computedProductDiscount += $lineDiscount;

                $preparedItems[] = [
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'unit_price' => $price,
                    'quantity' => $qty,
                    'subtotal' => $lineNetSubtotal,
                    'discount' => $lineDiscount,
                    'promotional_discount' => (float) ($promoCalc['lines'][$itemIndex]['discount'] ?? 0),
                ];
            }

            $subtotal = round($computedSubtotal, 2);
            $computedProductDiscount = round($computedProductDiscount, 2);

            if ($request->has('extra_discount_amount')) {
                $extraDiscountAmount = max(0, (float) $request->input('extra_discount_amount', 0));
                $productAndExtraDiscount = min($subtotal, round($computedProductDiscount + $extraDiscountAmount, 2));
            } else {
                $productAndExtraDiscount = min($subtotal, max($computedProductDiscount, round((float) ($request->discount_amount ?? 0), 2)));
            }

            $payableAmount = max(0, round($subtotal - $productAndExtraDiscount - $promotionalDiscount, 2));
            $tenderedAmount = max(0, (float) ($request->paid_amount ?? 0));
            // Cap stored paid_amount at payableAmount so cash change returned to customer never inflates revenue/cash collected
            $paidAmount = min($payableAmount, round($tenderedAmount, 2));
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

            foreach ($preparedItems as $pItem) {
                PosOrderItem::create([
                    'pos_order_id' => $order->id,
                    'product_id' => $pItem['product_id'],
                    'product_name' => $pItem['product_name'],
                    'unit_price' => $pItem['unit_price'],
                    'quantity' => $pItem['quantity'],
                    'subtotal' => $pItem['subtotal'],
                    'discount' => $pItem['discount'],
                    'promotional_discount' => $pItem['promotional_discount'] ?? 0,
                ]);

                // Update product stock via StockService
                $stockService->recordOut(
                    $pItem['product_id'],
                    (float) $pItem['quantity'],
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
        $order = PosOrder::with(['customer', 'items.product', 'creator', 'branch'])->findOrFail($id);
        return view('admin.pos-order.show', compact('order'));
    }

    /**
     * Calculate remaining un-restocked item quantities for an order (accounts for approved restocked returns).
     */
    protected function unreturnedQuantitiesForOrder(int $orderId, iterable $items): array
    {
        $restockedByProduct = ReturnOrderItem::where('order_type', 'pos')
            ->where('order_id', $orderId)
            ->where('restock', true)
            ->where('condition', 'good')
            ->whereHas('returnOrder', function ($q) {
                $q->where('status', 'approved');
            })
            ->selectRaw('product_id, SUM(return_qty) as total_restocked')
            ->groupBy('product_id')
            ->pluck('total_restocked', 'product_id');

        $result = [];
        foreach ($items as $item) {
            $pid = (int) $item->product_id;
            $alreadyRestocked = (float) ($restockedByProduct[$pid] ?? 0);
            $netQty = max(0, round((float) $item->quantity - $alreadyRestocked, 2));
            if ($alreadyRestocked > 0) {
                $restockedByProduct[$pid] = max(0, $alreadyRestocked - (float) $item->quantity);
            }
            if ($netQty > 0) {
                $result[] = [
                    'product_id' => $pid,
                    'quantity' => $netQty,
                ];
            }
        }

        return $result;
    }

    /**
     * Remove the specified resource from storage (soft-delete with stock reversal if active).
     */
    public function destroy(string $id, SoftDeleteService $softDeleteService)
    {
        $stockService = app(\App\Services\StockService::class);

        try {
            return DB::transaction(function () use ($id, $softDeleteService, $stockService) {
                $order = PosOrder::with('items')->lockForUpdate()->findOrFail($id);
                $wasActive = ($order->order_status !== 'cancelled');
                $orderNumber = $order->order_number;
                $reversibleItems = $wasActive
                    ? $this->unreturnedQuantitiesForOrder($order->id, $order->items)
                    : [];

                $result = $softDeleteService->delete($order, $this->trashModuleKey());
                if (! $result['success']) {
                    DB::rollBack();
                    return response()->json($result, 422);
                }

                if ($wasActive) {
                    $userId = auth('admin')->id() ?? auth()->id();
                    foreach ($reversibleItems as $ri) {
                        $stockService->recordReversal(
                            $ri['product_id'],
                            $ri['quantity'],
                            'pos_order',
                            (int) $id,
                            $orderNumber,
                            "POS order moved to trash - stock restored: {$orderNumber}",
                            $userId
                        );
                    }
                }

                return response()->json($result, 200);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete POS order: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Restore a soft-deleted POS order and re-deduct stock if it was active.
     */
    public function restoreTrash($id, RestoreService $restoreService)
    {
        $stockService = app(\App\Services\StockService::class);

        try {
            return DB::transaction(function () use ($id, $restoreService, $stockService) {
                $order = PosOrder::onlyTrashed()->lockForUpdate()->findOrFail($id);
                $trashedItems = PosOrderItem::withTrashed()->where('pos_order_id', $order->id)->get();
                $wasActive = ($order->order_status !== 'cancelled');
                $deductItems = $wasActive
                    ? $this->unreturnedQuantitiesForOrder($order->id, $trashedItems)
                    : [];

                if ($wasActive && !empty($deductItems)) {
                    $errors = $stockService->validateAvailability($deductItems);
                    if (!empty($errors)) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => 'Cannot restore POS order due to insufficient stock: ' . implode(' ', $errors),
                        ], 422);
                    }
                }

                $result = $restoreService->restore($order, $this->trashModuleKey());
                if (! $result['success']) {
                    DB::rollBack();
                    return response()->json($result, 422);
                }

                if ($wasActive) {
                    $userId = auth('admin')->id() ?? auth()->id();
                    foreach ($deductItems as $di) {
                        $stockService->recordOut(
                            $di['product_id'],
                            $di['quantity'],
                            'pos_order',
                            $order->id,
                            $order->order_number,
                            "POS order restored from trash: {$order->order_number}",
                            $userId,
                            true
                        );
                    }
                }

                return response()->json($result, 200);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to restore POS order: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function bulkRestoreTrash(Request $request, RestoreService $restoreService)
    {
        $ids = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ])['ids'];

        $restoredCount = 0;
        foreach ($ids as $id) {
            $resp = $this->restoreTrash($id, $restoreService);
            $payload = $resp->getData(true);
            if (empty($payload['success'])) {
                return response()->json($payload, 422);
            }
            $restoredCount += (int) ($payload['restored'] ?? 1);
        }

        return response()->json([
            'success' => true,
            'message' => "{$restoredCount} record(s) restored successfully.",
            'restored' => $restoredCount,
        ]);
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

        $activeQuery = (clone $query)->where('order_status', '!=', 'cancelled');

        $total_sales = (clone $activeQuery)->sum('payable_amount');
        $total_paid = (clone $activeQuery)->sum('paid_amount');
        $total_due = (clone $activeQuery)->sum('due_amount');
        $total_orders = (clone $activeQuery)->count();
        
        $recent_orders = PosOrder::with('customer')
                         ->whereMonth('order_date', $currentMonth)
                         ->whereYear('order_date', $currentYear)
                         ->latest('id')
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
            $order = PosOrder::with('items')->lockForUpdate()->findOrFail($id);

            if ($order->order_status === 'cancelled') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Order is already cancelled.']);
            }

            $hasAcceptedCollections = Collection::where('source_type', PosOrder::class)
                ->where('source_id', $order->id)
                ->where('status', 'accepted')
                ->exists();
            if ($hasAcceptedCollections) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel this order because due collections have already been accepted against it. Use the Return module instead.'
                ], 422);
            }

            $hasPendingReturns = ReturnOrderItem::where('order_type', 'pos')
                ->where('order_id', $order->id)
                ->whereHas('returnOrder', fn ($q) => $q->where('status', 'pending'))
                ->exists();
            if ($hasPendingReturns) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel this order while it has a pending return request.'
                ], 422);
            }

            // Auto-reject any pending due collections so they cannot be accepted later
            $adminId = auth('admin')->id() ?? auth()->id();
            Collection::where('source_type', PosOrder::class)
                ->where('source_id', $order->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'rejected_at' => now(),
                    'rejected_by' => $adminId,
                    'reject_reason' => 'Auto-rejected because POS order #' . $order->order_number . ' was cancelled.',
                ]);

            // Restore only remaining un-returned product stock via StockService
            $stockService = app(\App\Services\StockService::class);
            $reversibleItems = $this->unreturnedQuantitiesForOrder($order->id, $order->items);
            foreach ($reversibleItems as $ri) {
                $stockService->recordReversal(
                    $ri['product_id'],
                    $ri['quantity'],
                    'pos_order',
                    $order->id,
                    $order->order_number,
                    "POS order cancelled - stock restored: {$order->order_number}",
                    $adminId
                );
            }

            $order->update([
                'order_status' => 'cancelled',
                'due_amount' => 0,
            ]);

            OrderActivityService::logCancellation(
                order: $order,
                reason: 'Order cancelled by staff - remaining inventory restored and due cleared.'
            );

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Order cancelled successfully and remaining stock restored.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to cancel order: ' . $e->getMessage()]);
        }
    }

    /**
     * Export POS Order PDF
     */
    public function exportPdf($id)
    {
        $order = PosOrder::with(['customer', 'items.product', 'creator', 'branch'])->findOrFail($id);
        $pdf = Pdf::loadView('admin.pos-order.pdf', compact('order'));
        return $pdf->download('POS-Invoice-' . $order->order_number . '.pdf');
    }

    public function exportListPdf(Request $request)
    {
        $query = PosOrder::with(['customer', 'branch'])->latest();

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
        $query = PosOrder::with(['customer', 'branch'])->latest();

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
                    round((float) $o->discount_amount + (float) ($o->promotional_discount ?? 0), 2),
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
