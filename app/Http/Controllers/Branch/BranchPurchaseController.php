<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\BranchProduct;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\StockService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class BranchPurchaseController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {
        $this->middleware('can:inventory_purchase.list')->only(['index', 'show']);
        $this->middleware('can:inventory_purchase.create')->only(['create', 'store']);
        $this->middleware('can:inventory_purchase.edit')->only(['receive', 'cancel']);
    }

    public function index(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        if ($request->ajax()) {
            $query = InventoryPurchase::with(['vendor', 'branchUser'])
                ->where('branch_id', $branchId)
                ->latest('id');

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $s = trim((string) $request->input('search.value', ''));
                    if ($s !== '') {
                        $q->where('purchase_number', 'LIKE', "%{$s}%")
                          ->orWhereHas('vendor', fn ($vq) => $vq->where('name', 'LIKE', "%{$s}%"));
                    }
                })
                ->editColumn('purchase_number', fn ($p) => '<strong>' . e($p->purchase_number) . '</strong>')
                ->editColumn('purchase_date', fn ($p) => $p->purchase_date?->format('d M Y') ?? '-')
                ->addColumn('vendor_name', fn ($p) => e($p->vendor?->name ?? '-'))
                ->editColumn('total_amount', fn ($p) => '<strong>৳' . number_format((float) $p->total_amount, 2) . '</strong>')
                ->editColumn('paid_amount', fn ($p) => '<span class="text-success">৳' . number_format((float) $p->paid_amount, 2) . '</span>')
                ->editColumn('due_amount', fn ($p) => '<span class="text-danger">৳' . number_format((float) $p->due_amount, 2) . '</span>')
                ->addColumn('status_badge', function ($p) {
                    $cls = $p->status === 'received' ? 'success' : ($p->status === 'cancelled' ? 'danger' : 'warning');
                    return '<span class="badge badge-light-' . $cls . '">' . ucfirst($p->status) . '</span>';
                })
                ->addColumn('action', fn ($p) => '<a href="' . route('branch.purchase.show', $p->id) . '" class="btn btn-sm btn-outline-info">View</a>')
                ->rawColumns(['purchase_number', 'total_amount', 'paid_amount', 'due_amount', 'status_badge', 'action'])
                ->make(true);
        }

        return view('branch.purchase.index');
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
            'vendor_id' => 'required|integer|exists:vendors,id',
            'purchase_date' => 'required|date',
            'note' => 'nullable|string|max:1000',
            'paid_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_cost' => 'required|numeric|min:0',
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
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'total_cost' => $lineTotal,
                ];
            }

            $paid = min($totalAmount, round((float) ($validated['paid_amount'] ?? 0), 2));
            $due = max(0, round($totalAmount - $paid, 2));

            $purchase = InventoryPurchase::create([
                'branch_id' => $branchId,
                'purchase_number' => InventoryPurchase::generatePurchaseNumber($branchId),
                'vendor_id' => $validated['vendor_id'],
                'purchase_date' => $validated['purchase_date'],
                'total_amount' => $totalAmount,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_status' => ($due <= 0) ? 'paid' : ($paid > 0 ? 'partial' : 'due'),
                'status' => 'pending',
                'note' => $validated['note'] ?? null,
                'created_by' => null,
                'branch_user_id' => $branchUser->id,
            ]);

            foreach ($prepared as $line) {
                InventoryPurchaseItem::create([
                    'inventory_purchase_id' => $purchase->id,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'purchase_price' => $line['unit_cost'],
                    'received_quantity' => 0,
                ]);
            }

            return $purchase;
        });

        Toastr::success("Branch Purchase {$purchase->purchase_number} created (Pending Receive).", 'Success');
        return redirect()->route('branch.purchase.show', $purchase->id);
    }

    public function show(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $purchase = InventoryPurchase::with(['vendor', 'items.product', 'branchUser'])
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        return view('branch.purchase.show', compact('purchase'));
    }

    public function receive(string $id)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $purchase = InventoryPurchase::with('items')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        if ($purchase->status !== 'pending') {
            Toastr::warning('Only pending purchases can be received.', 'Warning');
            return back();
        }

        DB::transaction(function () use ($purchase, $branchId, $branchUser) {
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
                    branchId: $branchId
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
        $branchId = (int) auth('branch')->user()->branch_id;
        $purchase = InventoryPurchase::where('branch_id', $branchId)->findOrFail($id);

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
