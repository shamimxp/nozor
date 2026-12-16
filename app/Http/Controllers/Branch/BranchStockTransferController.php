<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Services\StockService;
use App\Services\StockTransferService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class BranchStockTransferController extends Controller
{
    public function __construct(
        protected StockTransferService $transferService,
        protected StockService $stockService
    ) {
        $this->middleware('can:stock_transfer.list')->only(['index', 'show', 'getSourceBranchProducts']);
        $this->middleware('can:stock_transfer.create')->only(['create', 'store']);
        $this->middleware('can:stock_transfer.edit')->only(['approve', 'receive', 'cancel']);
    }

    public function index(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;

        if ($request->ajax()) {
            $query = StockTransfer::with(['fromBranch', 'toBranch', 'items'])
                ->where(function ($q) use ($branchId) {
                    $q->where('from_branch_id', $branchId)
                      ->orWhere('to_branch_id', $branchId);
                })
                ->latest('id');

            if ($request->filled('direction')) {
                if ($request->direction === 'incoming') {
                    $query->where('from_branch_id', $branchId);
                } elseif ($request->direction === 'outgoing') {
                    $query->where('to_branch_id', $branchId);
                }
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $s = trim((string) $request->input('search.value', ''));
                    if ($s !== '') {
                        $q->where('transfer_number', 'LIKE', "%{$s}%")
                          ->orWhereHas('fromBranch', fn ($bq) => $bq->where('name', 'LIKE', "%{$s}%"))
                          ->orWhereHas('toBranch', fn ($bq) => $bq->where('name', 'LIKE', "%{$s}%"));
                    }
                })
                ->editColumn('transfer_number', fn ($t) => '<strong>' . e($t->transfer_number) . '</strong>')
                ->addColumn('type_badge', function ($t) use ($branchId) {
                    $isSupplier = (int) $t->from_branch_id === $branchId;
                    return '<span class="badge badge-light-' . ($isSupplier ? 'primary' : 'dark') . '">' . ($isSupplier ? 'Supply (Approve)' : 'Request (Receive)') . '</span>';
                })
                ->addColumn('from_branch_name', fn ($t) => e($t->fromBranch?->name ?? '-'))
                ->addColumn('to_branch_name', fn ($t) => e($t->toBranch?->name ?? '-'))
                ->addColumn('items_count', fn ($t) => $t->items->count() . ' item(s)')
                ->addColumn('status_badge', function ($t) {
                    $b = match($t->status) {
                        'pending' => 'warning', 'approved' => 'info', 'received' => 'success', 'cancelled' => 'danger', default => 'secondary'
                    };
                    return '<span class="badge badge-light-' . $b . ' text-uppercase">' . e($t->status) . '</span>';
                })
                ->addColumn('created_date', fn ($t) => $t->created_at?->format('d M Y, h:i A') ?? '-')
                ->addColumn('action', fn ($t) => '<a href="' . route('branch.stock-transfer.show', $t->id) . '" class="btn btn-sm btn-outline-primary">Open</a>')
                ->rawColumns(['transfer_number', 'type_badge', 'status_badge', 'action'])
                ->make(true);
        }

        return view('branch.stock_transfer.index', compact('branchId'));
    }

    public function create()
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        // Can request stock from ANY other active branch (Main Branch or any Sub-Branch)
        $sourceBranches = Branch::active()
            ->where('id', '!=', $branchId)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        return view('branch.stock_transfer.create', compact('sourceBranches'));
    }

    public function getSourceBranchProducts(int $fromBranchId)
    {
        if ($fromBranchId === Branch::MAIN_BRANCH_ID) {
            $products = Product::where('status', 1)
                ->orderBy('name')
                ->get()
                ->map(function (Product $p) {
                    $physical = $this->stockService->getAvailableStock($p->id, Branch::MAIN_BRANCH_ID);
                    $net = $this->transferService->getNetApprovableStock($p->id, Branch::MAIN_BRANCH_ID);
                    $img = $p->featured_image
                        ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
                        : asset('images/no-image.png');
                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'sku' => $p->model_no ?? '',
                        'image' => $img,
                        'stock' => $net,
                        'physical_stock' => $physical,
                        'is_manufacturer' => (bool) $p->is_manufacturer,
                    ];
                })
                ->filter(fn ($p) => $p['stock'] > 0)
                ->values();
        } else {
            $products = BranchProduct::with('product')
                ->where('branch_id', $fromBranchId)
                ->where('status', 1)
                ->where('stock', '>', 0)
                ->get()
                ->filter(fn ($bp) => $bp->product !== null)
                ->map(function (BranchProduct $bp) use ($fromBranchId) {
                    $net = $this->transferService->getNetApprovableStock($bp->product_id, $fromBranchId);
                    $img = $bp->product->featured_image
                        ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($bp->product->featured_image, '/'))
                        : asset('images/no-image.png');
                    return [
                        'id' => $bp->product_id,
                        'name' => $bp->product->name,
                        'sku' => $bp->product->model_no ?? '',
                        'image' => $img,
                        'stock' => $net,
                        'physical_stock' => (float) $bp->stock,
                        'is_manufacturer' => (bool) $bp->product->is_manufacturer,
                    ];
                })
                ->filter(fn ($p) => $p['stock'] > 0)
                ->values();
        }

        return response()->json(['products' => $products]);
    }

    public function store(Request $request)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $validated = $request->validate([
            'from_branch_id' => 'required|integer|exists:branches,id',
            'request_note' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.requested_qty' => 'required|numeric|gt:0',
        ]);

        try {
            $transfer = $this->transferService->createRequest(
                fromBranchId: (int) $validated['from_branch_id'],
                toBranchId: $branchId,
                items: $validated['items'],
                note: $validated['request_note'] ?? null,
                adminId: null,
                branchUserId: $branchUser->id
            );

            Toastr::success("Stock Transfer Request {$transfer->transfer_number} submitted (Pending).", 'Success');
            return redirect()->route('branch.stock-transfer.show', $transfer->id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    public function show(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $transfer = StockTransfer::with([
            'fromBranch',
            'toBranch',
            'items.product',
            'requestedByAdmin',
            'requestedByBranchUser',
            'approvedByAdmin',
            'approvedByBranchUser',
            'receivedByAdmin',
            'receivedByBranchUser',
            'cancelledByAdmin',
            'cancelledByBranchUser',
        ])
            ->where(function ($q) use ($branchId) {
                $q->where('from_branch_id', $branchId)
                  ->orWhere('to_branch_id', $branchId);
            })
            ->findOrFail($id);

        $availableStocks = [];
        $reservedStocks = [];
        foreach ($transfer->items as $item) {
            $availableStocks[$item->id] = $this->stockService->getAvailableStock($item->product_id, $transfer->from_branch_id);
            $reservedStocks[$item->id] = $this->transferService->getReservedApprovedQty($item->product_id, $transfer->from_branch_id, $transfer->id);
        }

        return view('branch.stock_transfer.show', compact('transfer', 'availableStocks', 'reservedStocks', 'branchId'));
    }

    public function approve(Request $request, string $id)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;
        $transfer = StockTransfer::where('from_branch_id', $branchId)->findOrFail($id);

        $request->validate([
            'approved_qty' => 'required|array',
            'approved_qty.*' => 'required|numeric|min:0',
            'approve_note' => 'nullable|string|max:1000',
        ]);

        try {
            $this->transferService->approve(
                transfer: $transfer,
                approvedQuantities: $request->input('approved_qty', []),
                note: $request->input('approve_note'),
                adminId: null,
                branchUserId: $branchUser->id,
                actingBranchId: $branchId
            );

            Toastr::success("Stock Transfer {$transfer->transfer_number} approved.", 'Success');
            return back();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    public function receive(Request $request, string $id)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;
        $transfer = StockTransfer::where('to_branch_id', $branchId)->findOrFail($id);

        $request->validate([
            'received_qty' => 'required|array',
            'received_qty.*' => 'required|numeric|min:0',
            'receive_note' => 'nullable|string|max:1000',
        ]);

        try {
            $this->transferService->receive(
                transfer: $transfer,
                receivedQuantities: $request->input('received_qty', []),
                note: $request->input('receive_note'),
                adminId: null,
                branchUserId: $branchUser->id,
                actingBranchId: $branchId
            );

            Toastr::success("Stock Transfer {$transfer->transfer_number} received & stock transferred!", 'Success');
            return back();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    public function cancel(Request $request, string $id)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $transfer = StockTransfer::where(function ($q) use ($branchId) {
            $q->where('from_branch_id', $branchId)->orWhere('to_branch_id', $branchId);
        })->findOrFail($id);

        try {
            $this->transferService->cancel(
                transfer: $transfer,
                reason: $request->input('cancel_reason'),
                adminId: null,
                branchUserId: $branchUser->id,
                actingBranchId: $branchId,
                isSuperAdmin: false
            );

            Toastr::success("Stock Transfer {$transfer->transfer_number} cancelled.", 'Success');
            return back();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }
}
