<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\InventoryPurchasePayment;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class BranchPurchaseController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {
        $this->middleware('can:inventory_purchase.list')->only([
            'index',
            'show',
            'paymentHistory',
            'vendorHistory',
            'vendorHistoryPdf',
        ]);
        $this->middleware('can:inventory_purchase.create')->only(['create', 'store']);
        $this->middleware('can:inventory_purchase.edit')->only(['receive', 'cancel', 'addPayment']);
    }

    private function currentBranchId(): int
    {
        return (int) auth('branch')->user()->branch_id;
    }

    private function isMainBranch(): bool
    {
        $branch = auth('branch')->user()?->branch;

        return (bool) ($branch && ($branch->is_main || (int) $branch->id === Branch::MAIN_BRANCH_ID));
    }

    private function scopedPurchaseQuery(?int $requestedBranchId = null)
    {
        $query = InventoryPurchase::query();

        if (!$this->isMainBranch()) {
            $query->where('branch_id', $this->currentBranchId());
        } elseif ($requestedBranchId && $requestedBranchId > 0) {
            $query->where('branch_id', $requestedBranchId);
        }

        return $query;
    }

    private function findScopedPurchase(string $id, bool $lock = false): InventoryPurchase
    {
        $query = $this->scopedPurchaseQuery();
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($id);
    }

    public function index(Request $request)
    {
        $isMainBranch = $this->isMainBranch();
        $branchId = $this->currentBranchId();
        $canPay = auth('branch')->user()->can('inventory_purchase.edit');

        if ($request->ajax()) {
            $requestedBranchId = $isMainBranch && $request->filled('branch_id')
                ? (int) $request->input('branch_id')
                : null;

            $query = $this->scopedPurchaseQuery($requestedBranchId)
                ->with(['vendor', 'branchUser', 'branch'])
                ->latest('id');

            if ($request->filled('purchase_number')) {
                $query->where('purchase_number', 'LIKE', '%' . trim((string) $request->purchase_number) . '%');
            }
            if ($request->filled('vendor_id')) {
                $query->where('vendor_id', (int) $request->vendor_id);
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

            $search = trim((string) $request->input('search.value', ''));
            if ($search !== '') {
                $query->where(function ($sq) use ($search) {
                    $sq->where('purchase_number', 'LIKE', "%{$search}%")
                        ->orWhereHas('vendor', function ($vq) use ($search) {
                            $vq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('phone', 'LIKE', "%{$search}%");
                        });
                });
            }

            $summaryQuery = (clone $query)->reorder()->where('status', '!=', 'cancelled');
            $summary = [
                'total_amount' => number_format((float) (clone $summaryQuery)->sum('total_amount'), 2),
                'paid_amount'  => number_format((float) (clone $summaryQuery)->sum('paid_amount'), 2),
                'due_amount'   => number_format((float) (clone $summaryQuery)->sum('due_amount'), 2),
            ];

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('purchase_number', fn ($p) => '<strong>' . e($p->purchase_number) . '</strong>')
                ->editColumn('purchase_date', fn ($p) => $p->purchase_date?->format('d M Y') ?? '-')
                ->addColumn('branch_name', function ($p) {
                    $name = $p->branch?->name ?? ('Branch #' . $p->branch_id);
                    $cls = $p->branch?->is_main ? 'badge-light-primary' : 'badge-light-info';

                    return '<span class="badge ' . $cls . '">' . e($name) . '</span>';
                })
                ->addColumn('vendor_name', function ($p) {
                    $phone = $p->vendor?->phone;
                    $html = '<strong>' . e($p->vendor?->name ?? '-') . '</strong>';
                    if ($phone) {
                        $html .= '<br><small class="text-muted">' . e($phone) . '</small>';
                    }

                    return $html;
                })
                ->editColumn('total_amount', fn ($p) => '<strong>৳' . number_format((float) $p->total_amount, 2) . '</strong>')
                ->editColumn('paid_amount', fn ($p) => '<span class="text-success font-weight-bold">৳' . number_format((float) $p->paid_amount, 2) . '</span>')
                ->editColumn('due_amount', fn ($p) => '<span class="' . ((float) $p->due_amount > 0 ? 'text-danger font-weight-bold' : 'text-muted') . '">৳' . number_format((float) $p->due_amount, 2) . '</span>')
                ->addColumn('status_badge', function ($p) {
                    $map = [
                        'received'  => 'success',
                        'confirm'   => 'info',
                        'cancelled' => 'danger',
                        'pending'   => 'warning',
                    ];
                    $cls = $map[$p->status] ?? 'secondary';

                    return '<span class="badge badge-light-' . $cls . ' text-uppercase">' . e($p->status) . '</span>';
                })
                ->addColumn('action', function ($p) use ($canPay) {
                    $btn = '<div class="d-inline-flex flex-wrap justify-content-end" style="gap: 5px;">';
                    $btn .= '<a href="' . route('branch.purchase.show', $p->id) . '" class="btn btn-sm btn-info d-inline-flex align-items-center text-nowrap" style="gap: 4px;"><i data-feather="eye"></i><span>Details</span></a>';

                    if ($canPay && (float) $p->due_amount > 0 && $p->status !== 'cancelled') {
                        $btn .= '<button type="button" class="btn btn-sm btn-success d-inline-flex align-items-center text-nowrap payPurchaseBtn" style="gap: 4px;"'
                            . ' data-id="' . $p->id . '"'
                            . ' data-purchase-number="' . e($p->purchase_number) . '"'
                            . ' data-vendor-name="' . e($p->vendor?->name ?? '-') . '"'
                            . ' data-due="' . round((float) $p->due_amount, 2) . '">'
                            . '<i data-feather="dollar-sign"></i><span>Pay</span></button>';
                    }

                    $btn .= '<button type="button" class="btn btn-sm btn-outline-info d-inline-flex align-items-center text-nowrap paymentHistoryBtn" style="gap: 4px;"'
                        . ' data-id="' . $p->id . '"'
                        . ' data-purchase-number="' . e($p->purchase_number) . '">'
                        . '<i data-feather="clock"></i><span>History</span></button>';
                    $btn .= '</div>';

                    return $btn;
                })
                ->rawColumns(['purchase_number', 'branch_name', 'vendor_name', 'total_amount', 'paid_amount', 'due_amount', 'status_badge', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        // Only show relevant vendors in filter dropdown for sub-branch (branch isolation)
        if ($isMainBranch) {
            $vendors = Vendor::orderBy('name')->get();
            $branches = Branch::orderByDesc('is_main')->orderBy('name')->get();
        } else {
            $vendorIds = InventoryPurchase::where('branch_id', $branchId)
                ->distinct()
                ->pluck('vendor_id')
                ->filter()
                ->all();
            $vendors = Vendor::whereIn('id', $vendorIds)->orderBy('name')->get();
            $branches = collect();
        }

        return view('branch.purchase.index', compact('vendors', 'branches', 'isMainBranch'));
    }

    public function create()
    {
        $vendors = Vendor::orderBy('name')->get();
        // Hybrid Model: Branch can purchase any active non-manufacture product (auto-assigns into branch_products on receive)
        $products = Product::where('status', 1)
            ->where('is_manufacturer', 0)
            ->orderBy('name')
            ->get();

        return view('branch.purchase.create', compact('vendors', 'products'));
    }

    public function store(Request $request)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $validated = $request->validate([
            'vendor_id'          => 'required|integer|exists:vendors,id',
            'purchase_date'      => 'required|date',
            'note'               => 'nullable|string|max:1000',
            'paid_amount'        => 'nullable|numeric|min:0',
            'payment_method'     => 'nullable|string|max:100',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity'   => 'required|numeric|gt:0',
            'items.*.unit_cost'  => 'required|numeric|min:0',
        ]);

        // Block purchasing manufacture products directly in sub-branches
        $productIds = collect($validated['items'])->pluck('product_id')->unique()->all();
        $hasManufacture = Product::whereIn('id', $productIds)->where('is_manufacturer', 1)->exists();
        if ($hasManufacture) {
            return back()->withErrors(['items' => 'Manufacture products cannot be purchased directly by a branch. Request stock via Stock Transfer instead.'])->withInput();
        }

        $purchase = DB::transaction(function () use ($validated, $branchId, $branchUser) {
            $totalAmount = 0.0;
            $prepared = [];

            foreach ($validated['items'] as $row) {
                $qty = round((float) $row['quantity'], 2);
                $cost = round((float) $row['unit_cost'], 2);
                $lineTotal = round($qty * $cost, 2);
                $totalAmount += $lineTotal;

                $prepared[] = [
                    'product_id' => (int) $row['product_id'],
                    'quantity'   => $qty,
                    'unit_cost'  => $cost,
                    'total_cost' => $lineTotal,
                ];
            }

            $paid = min($totalAmount, round((float) ($validated['paid_amount'] ?? 0), 2));
            $due = max(0, round($totalAmount - $paid, 2));

            $purchase = InventoryPurchase::create([
                'branch_id'       => $branchId,
                'purchase_number' => InventoryPurchase::generatePurchaseNumber($branchId),
                'vendor_id'       => $validated['vendor_id'],
                'purchase_date'   => $validated['purchase_date'],
                'total_amount'    => $totalAmount,
                'paid_amount'     => $paid,
                'due_amount'      => $due,
                'status'          => 'pending',
                'note'            => $validated['note'] ?? null,
                'created_by'      => null,
                'branch_user_id'  => $branchUser->id,
            ]);

            if ($paid > 0) {
                InventoryPurchasePayment::create([
                    'inventory_purchase_id' => $purchase->id,
                    'branch_id'             => $branchId,
                    'vendor_id'             => $purchase->vendor_id,
                    'amount'                => $paid,
                    'payment_date'          => $validated['purchase_date'],
                    'payment_method'        => $validated['payment_method'] ?? 'Cash',
                    'note'                  => 'Initial payment for Purchase #' . $purchase->purchase_number,
                    'created_by'            => null,
                    'branch_user_id'        => $branchUser->id,
                ]);
            }

            foreach ($prepared as $line) {
                InventoryPurchaseItem::create([
                    'inventory_purchase_id' => $purchase->id,
                    'product_id'            => $line['product_id'],
                    'quantity'              => $line['quantity'],
                    'purchase_price'        => $line['unit_cost'],
                    'received_quantity'     => 0,
                ]);
            }

            return $purchase;
        });

        Toastr::success("Branch Purchase {$purchase->purchase_number} created (Pending Receive).", 'Success');

        return redirect()->route('branch.purchase.show', $purchase->id);
    }

    public function show(string $id)
    {
        $purchase = $this->scopedPurchaseQuery()
            ->with([
                'vendor',
                'branch',
                'items.product',
                'branchUser',
                'payments' => fn ($q) => $q->with(['branchUser', 'creator'])->latest('payment_date')->latest('id'),
            ])
            ->findOrFail($id);

        $canPay = auth('branch')->user()->can('inventory_purchase.edit');

        return view('branch.purchase.show', compact('purchase', 'canPay'));
    }

    public function addPayment(Request $request, string $id)
    {
        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_date'   => 'required|date',
            'payment_method' => 'nullable|string|max:100',
            'note'           => 'nullable|string|max:1000',
        ]);

        $branchUser = auth('branch')->user();

        try {
            DB::beginTransaction();

            $purchase = $this->findScopedPurchase($id, lock: true);

            if ($purchase->status === 'cancelled') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot add payment to a cancelled purchase.',
                ], 422);
            }

            $amount = round((float) $request->amount, 2);
            $dueAmount = round((float) $purchase->due_amount, 2);

            if ($dueAmount <= 0) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'This purchase is already fully paid.',
                ], 422);
            }

            if ($amount > $dueAmount) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount cannot exceed due amount (৳' . number_format($dueAmount, 2) . ').',
                ], 422);
            }

            InventoryPurchasePayment::create([
                'inventory_purchase_id' => $purchase->id,
                'branch_id'             => (int) $purchase->branch_id,
                'vendor_id'             => $purchase->vendor_id,
                'amount'                => $amount,
                'payment_date'          => $request->payment_date,
                'payment_method'        => $request->payment_method ?: 'Cash',
                'note'                  => $request->note,
                'created_by'            => null,
                'branch_user_id'        => $branchUser->id,
            ]);

            $purchase->update([
                'paid_amount' => round((float) $purchase->paid_amount + $amount, 2),
                'due_amount'  => max(0, round($dueAmount - $amount, 2)),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment added successfully.',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Purchase not found or access denied for this branch.',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function paymentHistory(string $id)
    {
        $purchase = $this->scopedPurchaseQuery()
            ->with([
                'vendor',
                'branch',
                'payments' => fn ($q) => $q->with(['branchUser', 'creator'])->latest('payment_date')->latest('id'),
            ])
            ->findOrFail($id);

        return response()->json([
            'purchase_number' => $purchase->purchase_number,
            'branch_name'     => $purchase->branch?->name ?? ('Branch #' . $purchase->branch_id),
            'vendor_name'     => $purchase->vendor?->name ?? '-',
            'total_amount'    => number_format((float) $purchase->total_amount, 2),
            'paid_amount'     => number_format((float) $purchase->paid_amount, 2),
            'due_amount'      => number_format((float) $purchase->due_amount, 2),
            'payments'        => $purchase->payments->map(fn ($payment) => [
                'date'        => $payment->payment_date ? $payment->payment_date->format('d M, Y') : '-',
                'amount'      => number_format((float) $payment->amount, 2),
                'method'      => $payment->payment_method ?: 'Cash',
                'note'        => $payment->note ?: '-',
                'recorded_by' => $payment->branchUser?->name ?? $payment->creator?->name ?? 'System',
            ]),
        ]);
    }

    /**
     * Build branch-isolated (or Main-Branch multi-branch) vendor due summary rows.
     */
    private function buildVendorSummaryData(?int $requestedBranchId = null, string $search = ''): array
    {
        $isMainBranch = $this->isMainBranch();
        $scopedBranchId = $isMainBranch
            ? ($requestedBranchId && $requestedBranchId > 0 ? $requestedBranchId : null)
            : $this->currentBranchId();

        $baseQuery = InventoryPurchase::query()
            ->where('inventory_purchases.status', '!=', 'cancelled')
            ->whereNotNull('inventory_purchases.vendor_id');

        if ($scopedBranchId !== null) {
            $baseQuery->where('inventory_purchases.branch_id', $scopedBranchId);
        }

        $aggregates = (clone $baseQuery)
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

        // When Main Branch views All Branches, attach per-branch breakdown for each vendor in 1 query
        $branchBreakdownByVendor = [];
        if ($isMainBranch && $scopedBranchId === null && $aggregates->isNotEmpty()) {
            $vendorIds = $aggregates->pluck('vendor_id')->all();
            $breakdowns = InventoryPurchase::query()
                ->where('inventory_purchases.status', '!=', 'cancelled')
                ->whereIn('inventory_purchases.vendor_id', $vendorIds)
                ->leftJoin('branches', 'branches.id', '=', 'inventory_purchases.branch_id')
                ->select(
                    'inventory_purchases.vendor_id',
                    'inventory_purchases.branch_id',
                    DB::raw("COALESCE(branches.name, CONCAT('Branch #', inventory_purchases.branch_id)) as branch_name"),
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
                    'branch_id'       => (int) $b->branch_id,
                    'branch_name'     => $b->branch_name,
                    'orders_count'    => (int) $b->orders_count,
                    'total_purchased' => (float) $b->total_purchased,
                    'total_paid'      => (float) $b->total_paid,
                    'total_due'       => (float) $b->total_due,
                ];
            }
        }

        $rows = [];
        foreach ($aggregates as $agg) {
            $vId = (int) $agg->vendor_id;
            $rows[] = [
                'id'               => $vId,
                'name'             => $agg->vendor_name,
                'company'          => $agg->company_name ?: '-',
                'phone'            => $agg->phone ?: '-',
                'total_orders'     => (int) $agg->total_orders,
                'total_purchased'  => round((float) $agg->total_purchased, 2),
                'total_paid'       => round((float) $agg->total_paid, 2),
                'total_due'        => round((float) $agg->total_due, 2),
                'branch_breakdown' => $branchBreakdownByVendor[$vId] ?? [],
            ];
        }

        return $rows;
    }

    public function vendorHistory(Request $request)
    {
        $isMainBranch = $this->isMainBranch();
        $requestedBranchId = $isMainBranch && $request->filled('branch_id')
            ? (int) $request->input('branch_id')
            : null;

        if ($request->ajax()) {
            $search = trim((string) ($request->input('search_text') ?: $request->input('search.value', '')));
            $rows = $this->buildVendorSummaryData($requestedBranchId, $search);

            $summary = [
                'vendors_count'   => count($rows),
                'total_purchased' => number_format(array_sum(array_column($rows, 'total_purchased')), 2),
                'total_paid'      => number_format(array_sum(array_column($rows, 'total_paid')), 2),
                'total_due'       => number_format(array_sum(array_column($rows, 'total_due')), 2),
            ];

            return DataTables::of(collect($rows))
                ->addIndexColumn()
                ->addColumn('vendor_info', function ($r) {
                    $html = '<strong>' . e($r['name']) . '</strong>';
                    if ($r['phone'] && $r['phone'] !== '-') {
                        $html .= '<br><small class="text-muted">' . e($r['phone']) . '</small>';
                    }

                    return $html;
                })
                ->addColumn('branch_summary', function ($r) use ($isMainBranch, $requestedBranchId) {
                    if (!$isMainBranch || $requestedBranchId) {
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
                ->editColumn('total_orders', fn ($r) => '<span class="badge badge-light-primary">' . $r['total_orders'] . '</span>')
                ->editColumn('total_purchased', fn ($r) => '<strong>৳' . number_format($r['total_purchased'], 2) . '</strong>')
                ->editColumn('total_paid', fn ($r) => '<span class="text-success font-weight-bold">৳' . number_format($r['total_paid'], 2) . '</span>')
                ->editColumn('total_due', fn ($r) => '<span class="' . ($r['total_due'] > 0 ? 'text-danger font-weight-bold' : 'text-success') . '">৳' . number_format($r['total_due'], 2) . '</span>')
                ->addColumn('action', function ($r) use ($isMainBranch, $requestedBranchId) {
                    $params = ['vendor_id' => $r['id']];
                    if ($isMainBranch && $requestedBranchId) {
                        $params['branch_id'] = $requestedBranchId;
                    }

                    return '<a href="' . route('branch.purchase.index', $params) . '" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center text-nowrap" style="gap: 4px;">'
                        . '<i data-feather="list"></i><span>Purchases</span></a>';
                })
                ->rawColumns(['vendor_info', 'branch_summary', 'total_orders', 'total_purchased', 'total_paid', 'total_due', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $branches = $isMainBranch
            ? Branch::orderByDesc('is_main')->orderBy('name')->get()
            : collect();
        $currentBranch = auth('branch')->user()?->branch;

        return view('branch.purchase.vendor_history', compact('isMainBranch', 'branches', 'currentBranch'));
    }

    public function vendorHistoryPdf(Request $request)
    {
        $isMainBranch = $this->isMainBranch();
        $requestedBranchId = $isMainBranch && $request->filled('branch_id')
            ? (int) $request->input('branch_id')
            : null;

        $data = $this->buildVendorSummaryData($requestedBranchId);

        if (!$isMainBranch) {
            $scopeLabel = auth('branch')->user()?->branch?->name ?? ('Branch #' . $this->currentBranchId());
        } elseif ($requestedBranchId) {
            $scopeLabel = Branch::where('id', $requestedBranchId)->value('name') ?? ('Branch #' . $requestedBranchId);
        } else {
            $scopeLabel = 'All Branches (Main Branch Summary)';
        }

        $pdf = Pdf::loadView('branch.purchase.vendor_history_pdf', compact('data', 'scopeLabel', 'isMainBranch', 'requestedBranchId'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('branch_vendor_due_summary_' . date('Y-m-d') . '.pdf');
    }

    public function receive(string $id)
    {
        $branchUser = auth('branch')->user();
        $purchase = $this->scopedPurchaseQuery()->with('items')->findOrFail($id);
        $targetBranchId = (int) $purchase->branch_id;

        if ($purchase->status !== 'pending') {
            Toastr::warning('Only pending purchases can be received.', 'Warning');

            return back();
        }

        DB::transaction(function () use ($purchase, $targetBranchId, $branchUser) {
            foreach ($purchase->items as $item) {
                $item->received_quantity = $item->quantity;
                $item->save();

                $this->stockService->recordIn(
                    productId: $item->product_id,
                    quantity: (float) $item->quantity,
                    sourceType: 'purchase',
                    sourceId: $purchase->id,
                    reference: $purchase->purchase_number,
                    note: "Branch purchase received: {$purchase->purchase_number}",
                    userId: $branchUser->id,
                    branchId: $targetBranchId
                );
            }

            $purchase->status = 'received';
            $purchase->save();
        });

        Toastr::success("Purchase {$purchase->purchase_number} received & branch stock updated!", 'Success');

        return back();
    }

    public function cancel(string $id)
    {
        $purchase = $this->findScopedPurchase($id);

        if ($purchase->status !== 'pending') {
            Toastr::error('Only pending purchases can be cancelled.', 'Error');

            return back();
        }

        $purchase->status = 'cancelled';
        $purchase->save();

        Toastr::success("Purchase {$purchase->purchase_number} cancelled.", 'Success');

        return back();
    }
}
