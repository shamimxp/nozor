<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\InventoryPurchasePayment;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;

class InventoryPurchaseController extends Controller
{
    use AuthorizesAdminModule;

    public function __construct()
    {
        $this->authorizeAdminModule('inventory_purchase', [
            'inventory_purchase.list' => ['vendorHistory', 'vendorHistoryPdf'],
            'inventory_purchase.show' => ['paymentHistory'],
            'inventory_purchase.edit' => ['receive', 'receiveStore', 'addPayment'],
        ]);
    }

    private function calculatePurchaseTotals(array $products): array
    {
        $totalAmount = 0;

        foreach ($products as $item) {
            $quantity = (float) ($item['quantity'] ?? 0);
            $price = (float) ($item['price'] ?? 0);
            $totalAmount += $quantity * $price;
        }

        return [
            'total_amount' => round($totalAmount, 2),
        ];
    }

    private function validatePaymentAmount(Request $request): array
    {
        return $this->buildPaymentSummary($request->products ?? [], (float) ($request->paid_amount ?? 0));
    }

    private function buildPaymentSummary(array $products, float $paidAmount): array
    {
        $totals = $this->calculatePurchaseTotals($products);
        $paidAmount = round($paidAmount, 2);

        if ($paidAmount > $totals['total_amount']) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Paid amount cannot be greater than Grand Total.',
            ]);
        }

        return [
            'total_amount' => $totals['total_amount'],
            'paid_amount' => $paidAmount,
            'due_amount' => round($totals['total_amount'] - $paidAmount, 2),
        ];
    }

    private function ensureStatusColumnSupportsWorkflow(): void
    {
        DB::statement("UPDATE inventory_purchases SET status = 'confirm' WHERE status = 'confirmed'");
        DB::statement("ALTER TABLE inventory_purchases MODIFY status ENUM('pending', 'confirm', 'received') NOT NULL DEFAULT 'pending'");
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = InventoryPurchase::with(['vendor', 'branch'])->latest();

            if ($request->filled('branch_id')) {
                $query->where('branch_id', (int) $request->branch_id);
            }

            if ($request->filled('purchase_number')) {
                $query->where('purchase_number', 'like', '%' . $request->purchase_number . '%');
            }

            if ($request->filled('vendor_id')) {
                $query->where('vendor_id', $request->vendor_id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('date_from')) {
                $query->whereDate('purchase_date', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $query->whereDate('purchase_date', '<=', $request->date_to);
            }

            $summaryQuery = (clone $query)->reorder()->where('status', '!=', 'cancelled');
            $summary = [
                'total_amount' => number_format((float) (clone $summaryQuery)->sum('total_amount'), 2),
                'paid_amount' => number_format((float) (clone $summaryQuery)->sum('paid_amount'), 2),
                'due_amount' => number_format((float) (clone $summaryQuery)->sum('due_amount'), 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('branch_name', function ($r) {
                    $name = $r->branch?->name ?? 'Main Branch';
                    $cls = ($r->branch?->is_main ?? true) ? 'badge-light-primary' : 'badge-light-info';
                    return '<span class="badge ' . $cls . '">' . e($name) . '</span>';
                })
                ->addColumn('purchase_date', fn($r) => $r->purchase_date ? $r->purchase_date->format('d M, Y') : '-')
                ->addColumn('vendor_name', function ($r) {
                    $phone = $r->vendor?->phone ?? '-';
                    return e($r->vendor?->name ?? '-') . '<br><small>' . e($phone) . '</small>';
                })
                ->addColumn('paid_amount', fn($r) => number_format($r->paid_amount ?? 0, 2))
                ->addColumn('due_amount', fn($r) => number_format($r->due_amount ?? 0, 2))
                ->addColumn('status_badge', function($r) {
                    $class = [
                        'pending' => 'warning',
                        'confirm' => 'info',
                        'received' => 'success',
                        'cancelled' => 'danger',
                    ][$r->status] ?? 'secondary';
                    return '<span class="badge badge-light-'.$class.' text-uppercase">'.$r->status.'</span>';
                })
                ->addColumn('action', function($r) {
                    $btn = '<div class="d-flex flex-wrap">';
                    $btn .= perm_html('inventory_purchase.show', '<a href="'.route('admin.inventory-purchase.show', $r->id).'" class="btn btn-info btn-sm mr-1 mb-25"><i data-feather="eye"></i> Details</a>');
                    if ($r->due_amount > 0 && $r->status !== 'cancelled') {
                        $btn .= perm_html('inventory_purchase.create', '<button type="button" class="btn btn-success btn-sm mr-1 mb-25 payPurchaseBtn"
                            data-id="'.$r->id.'"
                            data-purchase-number="'.$r->purchase_number.'"
                            data-vendor-name="'.e($r->vendor->name ?? '-').'"
                            data-due="'.$r->due_amount.'"><i data-feather="dollar-sign"></i> Pay</button>');
                    }
                    $btn .= perm_html('inventory_purchase.create', '<button type="button" class="btn btn-outline-info btn-sm mr-1 mb-25 paymentHistoryBtn"
                        data-id="'.$r->id.'"
                        data-purchase-number="'.$r->purchase_number.'"><i data-feather="clock"></i> History</button>');
                    if ($r->status == 'pending') {
                        $btn .= perm_html('inventory_purchase.edit', '<a href="'.route('admin.inventory-purchase.edit', $r->id).'" class="btn btn-primary btn-sm mr-1 mb-25"><i data-feather="edit"></i></a>');
                    }
                    if(in_array($r->status, ['confirm'])) {
                        $btn .= perm_html('inventory_purchase.show', '<a href="'.route('admin.inventory-purchase.receive', $r->id).'" class="btn btn-success btn-sm mr-1 mb-25"><i data-feather="download"></i> Receive</a>');
                    }
                    $btn .= '</div>';
                    return $btn;
                })
                ->filterColumn('vendor.name', function ($q, $keyword) {
                    $q->whereHas('vendor', function ($sub) use ($keyword) {
                        $sub->where('name', 'like', "%{$keyword}%")
                            ->orWhere('phone', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['branch_name', 'vendor_name', 'status_badge', 'action'])
                ->with('summary', $summary)
                ->make(true);
        }

        $vendors = Vendor::orderBy('name')->get();
        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        return view('admin.inventory_purchase.index', compact('vendors', 'branches'));
    }

    public function create()
    {
        $vendors = Vendor::orderBy('name')->get();
        // Active catalog products (stock + manufacturer) — purchase restocks finished goods too
        $products = Product::where('status', 1)->orderBy('name')->get();
        $purchase_number = InventoryPurchase::generatePurchaseNumber();
        return view('admin.inventory_purchase.create', compact('vendors', 'products', 'purchase_number'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => 'required|exists:vendors,id,deleted_at,NULL',
            'purchase_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id,deleted_at,NULL',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.price' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        $payment = $this->validatePaymentAmount($request);

        try {
            DB::beginTransaction();

            $purchase = InventoryPurchase::create([
                'purchase_number' => InventoryPurchase::generatePurchaseNumber(),
                'vendor_id' => $request->vendor_id,
                'purchase_date' => $request->purchase_date,
                'status' => 'pending',
                'total_amount' => $payment['total_amount'],
                'paid_amount' => $payment['paid_amount'],
                'due_amount' => $payment['due_amount'],
                'note' => $request->note,
                'created_by' => auth()->id()
            ]);

            if ($payment['paid_amount'] > 0) {
                InventoryPurchasePayment::create([
                    'inventory_purchase_id' => $purchase->id,
                    'branch_id' => $purchase->branch_id ?? Branch::MAIN_BRANCH_ID,
                    'vendor_id' => $purchase->vendor_id,
                    'amount' => $payment['paid_amount'],
                    'payment_date' => now()->toDateString(),
                    'payment_method' => $request->payment_method ?? 'Cash',
                    'note' => 'Initial payment for Purchase #' . $purchase->purchase_number,
                    'created_by' => auth()->id(),
                ]);
            }

            foreach ($request->products as $item) {
                InventoryPurchaseItem::create([
                    'inventory_purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'purchase_price' => $item['price'],
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Purchase order created successfully.']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        $purchase = InventoryPurchase::with('items.product')->findOrFail($id);
        if ($purchase->status === 'received') {
            return redirect()->route('admin.inventory-purchase.index')->with('error', 'Received purchase cannot be edited.');
        }
        $vendors = Vendor::orderBy('name')->get();
        $products = Product::where('status', 1)->orderBy('name')->get();
        return view('admin.inventory_purchase.edit', compact('purchase', 'vendors', 'products'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'vendor_id' => 'required|exists:vendors,id,deleted_at,NULL',
            'purchase_date' => 'required|date',
            'status' => 'required|in:pending,confirm',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id,deleted_at,NULL',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $purchase = InventoryPurchase::lockForUpdate()->findOrFail($id);
            if ($purchase->status === 'received') {
                DB::rollBack();
                return response()->json(['error' => 'Received purchase cannot be edited.'], 422);
            }

            $payment = $this->buildPaymentSummary($request->products ?? [], (float) $purchase->paid_amount);
            $oldVendorId = (int) $purchase->vendor_id;

            $purchase->update([
                'vendor_id' => $request->vendor_id,
                'purchase_date' => $request->purchase_date,
                'total_amount' => $payment['total_amount'],
                'paid_amount' => $payment['paid_amount'],
                'due_amount' => $payment['due_amount'],
                'note' => $request->note,
                'status' => $request->status,
            ]);

            if ($oldVendorId !== (int) $request->vendor_id) {
                $purchase->payments()->update(['vendor_id' => $request->vendor_id]);
            }

            $purchase->items()->delete();
            foreach ($request->products as $item) {
                InventoryPurchaseItem::create([
                    'inventory_purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'purchase_price' => $item['price'],
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Purchase order updated successfully.']);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function receive($id)
    {
        $purchase = InventoryPurchase::with('items.product')->findOrFail($id);
        if($purchase->status === 'received'){
            return redirect()->route('admin.inventory-purchase.index')->with('error', 'Already received.');
        }
        return view('admin.inventory_purchase.receive', compact('purchase'));
    }

    public function receiveStore(Request $request, $id)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.receive_qty' => 'required|integer|min:0',
        ]);

        $stockService = app(\App\Services\StockService::class);

        try {
            DB::beginTransaction();

            $purchase = InventoryPurchase::lockForUpdate()->with('items')->findOrFail($id);
            if ($purchase->status === 'received') {
                DB::rollBack();
                return response()->json(['error' => 'Purchase order has already been received.'], 422);
            }

            $receivedAny = false;
            foreach ($request->items as $itemId => $data) {
                $item = $purchase->items()->findOrFail($itemId);
                $receiveQty = (int) ($data['receive_qty'] ?? 0);

                if ($receiveQty > (int) $item->quantity) {
                    DB::rollBack();
                    return response()->json([
                        'error' => "Receive quantity ({$receiveQty}) cannot exceed ordered quantity (" . (int) $item->quantity . ").",
                    ], 422);
                }

                if ($receiveQty <= 0) {
                    continue;
                }

                $receivedAny = true;
                $item->update(['received_quantity' => $receiveQty]);

                // Increase Stock and log to ledger
                $stockService->recordIn(
                    $item->product_id,
                    $receiveQty,
                    'purchase',
                    $purchase->id,
                    $purchase->purchase_number,
                    "Product purchase received: {$purchase->purchase_number}"
                );

                // Update cost price
                Product::where('id', $item->product_id)->update(['cost_price' => $item->purchase_price]);
            }

            if (!$receivedAny) {
                DB::rollBack();
                return response()->json(['error' => 'Please enter a receive quantity greater than 0 for at least one item.'], 422);
            }

            $purchase->update(['status' => 'received']);

            DB::commit();
            return response()->json(['success' => 'Inventory received and stock updated.']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $purchase = InventoryPurchase::with(['vendor', 'creator', 'items.product', 'payments'])->findOrFail($id);
        return view('admin.inventory_purchase.show', compact('purchase'));
    }

    public function addPayment(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $purchase = InventoryPurchase::lockForUpdate()->findOrFail($id);
            if ($purchase->status === 'cancelled') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot add payment to a cancelled purchase.',
                ], 422);
            }

            $amount = round((float) $request->amount, 2);
            $dueAmount = round((float) $purchase->due_amount, 2);

            if ($amount > $dueAmount) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount cannot exceed due amount.',
                ], 422);
            }

            InventoryPurchasePayment::create([
                'inventory_purchase_id' => $purchase->id,
                'branch_id' => $purchase->branch_id ?? Branch::MAIN_BRANCH_ID,
                'vendor_id' => $purchase->vendor_id,
                'amount' => $amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method ?? 'Cash',
                'note' => $request->note,
                'created_by' => auth()->id(),
            ]);

            $purchase->update([
                'paid_amount' => round((float) $purchase->paid_amount + $amount, 2),
                'due_amount' => max(0, round($dueAmount - $amount, 2)),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment added successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function paymentHistory($id)
    {
        $purchase = InventoryPurchase::with([
            'payments' => fn($query) => $query->with(['branchUser', 'creator'])->latest('payment_date')->latest('id'),
            'vendor',
            'branch',
        ])->findOrFail($id);

        return response()->json([
            'purchase_number' => $purchase->purchase_number,
            'branch_name' => $purchase->branch?->name ?? 'Main Branch',
            'vendor_name' => $purchase->vendor->name ?? '-',
            'total_amount' => number_format($purchase->total_amount, 2),
            'paid_amount' => number_format($purchase->paid_amount, 2),
            'due_amount' => number_format($purchase->due_amount, 2),
            'payments' => $purchase->payments->map(fn($payment) => [
                'date' => $payment->payment_date ? $payment->payment_date->format('d M, Y') : '-',
                'amount' => number_format($payment->amount, 2),
                'method' => $payment->payment_method,
                'note' => $payment->note ?: '-',
                'recorded_by' => $payment->branchUser?->name ?? $payment->creator?->name ?? 'Admin',
            ]),
        ]);
    }

    private function buildAdminVendorSummaryData(?int $branchId = null, string $search = ''): array
    {
        $query = InventoryPurchase::query()
            ->where('inventory_purchases.status', '!=', 'cancelled')
            ->whereNotNull('inventory_purchases.vendor_id');

        if ($branchId && $branchId > 0) {
            $query->where('inventory_purchases.branch_id', $branchId);
        }

        $aggregates = (clone $query)
            ->join('vendors', 'vendors.id', '=', 'inventory_purchases.vendor_id')
            ->select(
                'vendors.id as vendor_id',
                'vendors.name as vendor_name',
                'vendors.company_name as company_name',
                'vendors.phone as phone',
                DB::raw('COUNT(inventory_purchases.id) as total_orders'),
                DB::raw('COALESCE(SUM(inventory_purchases.total_amount), 0) as total_purchased'),
                DB::raw('COALESCE(SUM(inventory_purchases.paid_amount), 0) as total_paid'),
                DB::raw('COALESCE(SUM(inventory_purchases.due_amount), 0) as total_due')
            )
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('vendors.name', 'LIKE', "%{$search}%")
                        ->orWhere('vendors.company_name', 'LIKE', "%{$search}%")
                        ->orWhere('vendors.phone', 'LIKE', "%{$search}%");
                });
            })
            ->groupBy('vendors.id', 'vendors.name', 'vendors.company_name', 'vendors.phone')
            ->orderByDesc('total_due')
            ->orderByDesc('total_purchased')
            ->get();

        $branchBreakdownByVendor = [];
        if (!$branchId && $aggregates->isNotEmpty()) {
            $vendorIds = $aggregates->pluck('vendor_id')->all();
            $breakdowns = InventoryPurchase::query()
                ->where('inventory_purchases.status', '!=', 'cancelled')
                ->whereIn('inventory_purchases.vendor_id', $vendorIds)
                ->leftJoin('branches', 'branches.id', '=', 'inventory_purchases.branch_id')
                ->select(
                    'inventory_purchases.vendor_id',
                    'inventory_purchases.branch_id',
                    DB::raw("COALESCE(branches.name, 'Main Branch') as branch_name"),
                    DB::raw('COUNT(inventory_purchases.id) as orders_count'),
                    DB::raw('COALESCE(SUM(inventory_purchases.total_amount), 0) as total_purchased'),
                    DB::raw('COALESCE(SUM(inventory_purchases.paid_amount), 0) as total_paid'),
                    DB::raw('COALESCE(SUM(inventory_purchases.due_amount), 0) as total_due')
                )
                ->groupBy('inventory_purchases.vendor_id', 'inventory_purchases.branch_id', 'branches.name')
                ->orderBy('branches.name')
                ->get();

            foreach ($breakdowns as $b) {
                $branchBreakdownByVendor[(int) $b->vendor_id][] = [
                    'branch_id' => (int) $b->branch_id,
                    'branch_name' => $b->branch_name,
                    'orders_count' => (int) $b->orders_count,
                    'total_purchased' => (float) $b->total_purchased,
                    'total_paid' => (float) $b->total_paid,
                    'total_due' => (float) $b->total_due,
                ];
            }
        }

        $data = [];
        foreach ($aggregates as $agg) {
            $vId = (int) $agg->vendor_id;
            $data[] = [
                'id' => $vId,
                'name' => $agg->vendor_name,
                'company' => $agg->company_name ?: '-',
                'phone' => $agg->phone ?: '-',
                'total_orders' => (int) $agg->total_orders,
                'total_purchased' => round((float) $agg->total_purchased, 2),
                'total_paid' => round((float) $agg->total_paid, 2),
                'total_due' => round((float) $agg->total_due, 2),
                'branch_breakdown' => $branchBreakdownByVendor[$vId] ?? [],
            ];
        }

        return $data;
    }

    public function vendorHistory(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        if ($request->ajax()) {
            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            $rows = $this->buildAdminVendorSummaryData($branchId, $search);

            $summary = [
                'vendors_count' => count($rows),
                'total_purchased' => number_format(array_sum(array_column($rows, 'total_purchased')), 2),
                'total_paid' => number_format(array_sum(array_column($rows, 'total_paid')), 2),
                'total_due' => number_format(array_sum(array_column($rows, 'total_due')), 2),
            ];

            return DataTables::of(collect($rows))
                ->addIndexColumn()
                ->addColumn('branch_summary', function ($r) use ($branchId) {
                    if ($branchId) {
                        return '<span class="badge badge-light-primary">' . $r['total_orders'] . ' Orders</span>';
                    }
                    if (empty($r['branch_breakdown'])) {
                        return '<span class="text-muted">-</span>';
                    }
                    $parts = [];
                    foreach ($r['branch_breakdown'] as $b) {
                        $dueCls = $b['total_due'] > 0 ? 'text-danger' : 'text-success';
                        $parts[] = '<div class="small text-nowrap">'
                            . '<span class="badge badge-light-info mr-25">' . e($b['branch_name']) . '</span>'
                            . '<span>(' . $b['orders_count'] . ')</span> '
                            . '<strong class="' . $dueCls . '">Due: ৳' . number_format($b['total_due'], 2) . '</strong>'
                            . '</div>';
                    }
                    return implode('', $parts);
                })
                ->editColumn('total_purchased', fn($r) => number_format($r['total_purchased'], 2))
                ->editColumn('total_paid', fn($r) => number_format($r['total_paid'], 2))
                ->editColumn('total_due', fn($r) => number_format($r['total_due'], 2))
                ->rawColumns(['branch_summary'])
                ->with('summary', $summary)
                ->make(true);
        }

        $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        return view('admin.inventory_purchase.vendor_history', compact('branches'));
    }

    public function vendorHistoryPdf(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $data = $this->buildAdminVendorSummaryData($branchId);
        $scopeLabel = $branchId
            ? (Branch::where('id', $branchId)->value('name') ?? ('Branch #' . $branchId))
            : 'All Branches';

        $pdf = Pdf::loadView('admin.inventory_purchase.vendor_history_pdf', compact('data', 'scopeLabel', 'branchId'))
            ->setPaper('a4', 'portrait');
        return $pdf->download('vendor_inventory_due_list_' . date('Y-m-d') . '.pdf');
    }
}
