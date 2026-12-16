<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\BranchProduct;
use App\Models\Category;
use App\Models\Customer;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\SubCategory;
use App\Services\OrderActivityService;
use App\Services\ProductPriceCalculator;
use App\Services\PromotionalDiscountService;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class BranchPosController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {
        $this->middleware('can:pos_order.create')->only([
            'pos', 'getPosProducts', 'getPosSubcategories', 'getPosRecentOrders',
            'savePosCart', 'updatePosStock', 'storeOrder', 'storeCustomer'
        ]);
        $this->middleware('can:pos_order.list')->only(['ordersIndex', 'dueList', 'exportListPdf', 'exportListExcel']);
        $this->middleware('can:pos_order.show')->only(['orderShow', 'exportPdf']);
        $this->middleware('can:pos_order.edit')->only(['orderCancel']);
    }

    public function pos()
    {
        $branchUser = auth('branch')->user();
        $branch = $branchUser->branch;
        $branchId = (int) $branchUser->branch_id;

        $categories = Category::where('status', 1)->get();
        $customers = Customer::orderBy('name', 'asc')->get(['id', 'name', 'phone']);
        $promotionalOffers = app(PromotionalDiscountService::class)->activeOffersForFrontend();

        $cartKey = 'branch_pos_cart_' . $branchId;
        $posCart = session($cartKey, []);

        if (is_array($posCart) && !empty($posCart)) {
            $productIds = collect($posCart)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
            $branchStocks = BranchProduct::where('branch_id', $branchId)
                ->whereIn('product_id', $productIds)
                ->get(['product_id', 'stock'])
                ->keyBy('product_id');

            foreach ($posCart as $key => &$cartItem) {
                $pid = (int) ($cartItem['id'] ?? $key);
                $bStock = $branchStocks->has($pid) ? max(0, (int) $branchStocks->get($pid)->stock) : 0;
                // In sub-branches, even manufacture products strictly use branch stock!
                $cartItem['isManufacturer'] = false;
                $cartItem['stock'] = $bStock;

                $rawType = strtolower((string) ($cartItem['discountType'] ?? 'fixed'));
                $cartItem['discountType'] = in_array($rawType, ['percentage', 'percent'], true) ? 'percentage' : 'fixed';
                $cartItem['discountAmount'] = max(0, (float) ($cartItem['discountAmount'] ?? 0));
            }
            unset($cartItem);
        }

        return view('branch.pos.index', compact('branch', 'categories', 'customers', 'promotionalOffers', 'posCart'));
    }

    public function savePosCart(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $cartKey = 'branch_pos_cart_' . $branchId;
        $verKey = 'branch_pos_cart_version_' . $branchId;

        $version = (int) $request->input('version', 0);
        if ($version < (int) session($verKey, 0)) {
            return response()->json(['success' => true, 'ignored' => true]);
        }

        $items = $request->input('cart', []);
        $clean = [];

        if (is_array($items)) {
            foreach ($items as $key => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $productId = (int) ($item['id'] ?? $key);
                $quantity = (int) ($item['quantity'] ?? 0);
                $price = (float) ($item['price'] ?? 0);
                if ($productId < 1 || $quantity < 1 || $price <= 0) {
                    continue;
                }

                $rawType = is_scalar($item['discountType'] ?? null) ? strtolower((string) $item['discountType']) : 'fixed';
                $normalizedType = in_array($rawType, ['percentage', 'percent'], true) ? 'percentage' : 'fixed';

                $clean[$productId] = [
                    'id' => $productId,
                    'name' => mb_substr((string) ($item['name'] ?? ''), 0, 255),
                    'image' => mb_substr((string) ($item['image'] ?? ''), 0, 500),
                    'price' => $price,
                    'quantity' => $quantity,
                    'stock' => max(0, (int) ($item['stock'] ?? 0)),
                    'isManufacturer' => false,
                    'discountType' => $normalizedType,
                    'discountAmount' => max(0, (float) ($item['discountAmount'] ?? 0)),
                ];
            }
        }

        session([$cartKey => $clean, $verKey => $version]);
        return response()->json(['success' => true]);
    }

    public function updatePosStock(Request $request)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'add_quantity' => 'required|integer|min:1|max:1000000',
            'note' => 'nullable|string|max:500',
        ]);

        try {
            return DB::transaction(function () use ($validated, $branchId, $branchUser) {
                $product = Product::lockForUpdate()->findOrFail($validated['product_id']);

                if ($product->is_manufacturer) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Manufacture product stock cannot be added directly in a branch. Request via Stock Transfer.',
                    ], 422);
                }

                $addQty = (int) $validated['add_quantity'];
                $reason = !empty($validated['note']) ? trim($validated['note']) : 'Instant stock addition from Branch POS';

                $adjustment = StockAdjustment::create([
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'quantity' => $addQty,
                    'type' => 'addition',
                    'adjustment_date' => now()->toDateString(),
                    'reason' => $reason,
                    'created_by' => null,
                ]);

                $this->stockService->recordIn(
                    productId: $product->id,
                    quantity: (float) $addQty,
                    sourceType: 'stock_adjustment',
                    sourceId: $adjustment->id,
                    reference: 'ADJ-' . $adjustment->id,
                    note: $reason,
                    userId: $branchUser->id,
                    branchId: $branchId
                );

                $newStock = (int) $this->stockService->getAvailableStock($product->id, $branchId);

                return response()->json([
                    'success' => true,
                    'message' => "Branch stock increased by +{$addQty} successfully!",
                    'product_id' => $product->id,
                    'added_quantity' => $addQty,
                    'new_stock' => $newStock,
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update stock: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getPosProducts(Request $request, ProductPriceCalculator $calculator)
    {
        $branchId = (int) auth('branch')->user()->branch_id;

        $query = BranchProduct::with(['product.recipe.costSetting'])
            ->where('branch_id', $branchId)
            ->where('status', 1)
            ->whereHas('product', function ($q) use ($request) {
                $q->where('status', 1);
                if ($request->category_id) {
                    $q->where('category_id', (int) $request->category_id);
                }
                if ($request->sub_category_id) {
                    $q->where('sub_category_id', (int) $request->sub_category_id);
                }
                $searchTerm = trim((string) $request->input('search', ''));
                if ($searchTerm !== '') {
                    $q->where(function ($sq) use ($searchTerm) {
                        $sq->where('name', 'LIKE', '%' . $searchTerm . '%')
                           ->orWhere('model_no', 'LIKE', '%' . $searchTerm . '%');
                        if (ctype_digit($searchTerm)) {
                            $sq->orWhere('id', (int) $searchTerm);
                        }
                    });
                }
            });

        $allProducts = $query->orderByDesc('stock')->orderByDesc('id')->get()->map(function (BranchProduct $bp) use ($calculator) {
            $product = $bp->product;
            if (!$product) {
                return null;
            }

            if ($product->is_manufacturer) {
                try {
                    $calc = $calculator->calculate($product->id, null);
                    $displayPrice = (float) ($calc['retail_price'] ?? 0);
                } catch (\Exception $e) {
                    $displayPrice = (float) ($product->selling_price ?? 0);
                }
            } else {
                $displayPrice = $bp->selling_price !== null ? (float) $bp->selling_price : 0.0;
                if ($displayPrice <= 0) {
                    $displayPrice = (float) ($product->selling_price ?? 0);
                }
            }

            $product->display_price = $displayPrice;
            $product->branch_stock = (int) max(0, (float) ($bp->stock ?? 0));
            return $product;
        })->filter(fn ($p) => $p && $p->display_price > 0)->values();

        // Barcode / SKU Enter-to-add exact lookup (100% parity with Admin POS)
        $exactItem = null;
        $searchTerm = trim((string) $request->input('search', ''));
        if ($request->boolean('barcode_scan') && $searchTerm !== '') {
            $lowerTerm = mb_strtolower($searchTerm);
            $matched = $allProducts->first(function ($p) use ($lowerTerm, $searchTerm) {
                if ($p->model_no && mb_strtolower(trim((string) $p->model_no)) === $lowerTerm) {
                    return true;
                }
                if (ctype_digit($searchTerm) && (int) $p->id === (int) $searchTerm) {
                    return true;
                }
                return false;
            });

            if (!$matched && $allProducts->count() === 1) {
                $matched = $allProducts->first();
            }

            if ($matched) {
                $actualStock = (int) $matched->branch_stock;
                $rawType = strtolower(trim((string) ($matched->discount_type ?? '')));
                $hasType = in_array($rawType, ['percent', 'percentage', 'amount', 'fixed'], true);
                $exactItem = [
                    'id' => $matched->id,
                    'name' => $matched->name,
                    'image' => $matched->featured_image
                        ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($matched->featured_image, '/'))
                        : asset('images/no-image.png'),
                    'price' => (float) $matched->display_price,
                    'stock' => $actualStock,
                    'actualStock' => $actualStock,
                    'isManufacturer' => false, // Strict branch stock enforcement even for manufacture products
                    'isOutOfStock' => $actualStock <= 0,
                    'discountType' => in_array($rawType, ['percent', 'percentage'], true) ? 'percentage' : 'fixed',
                    'discountAmount' => $hasType ? max(0, (float) ($matched->discount_amount ?? 0)) : 0,
                ];
            }
        }

        $totalCount = $allProducts->count();
        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 30);

        $products = $allProducts->slice($offset, $limit);
        $remainingCount = max(0, $totalCount - ($offset + $limit));
        $hasMore = $remainingCount > 0;

        if ($products->isEmpty() && $offset == 0) {
            $html = '<div class="no-product-found w-100 text-center" style="grid-column: 1 / -1; min-height: 40vh; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 50px 0;">
                        <img src="' . asset('images/no-product-found.png') . '" alt="No Product Found" style="width: 150px; display: block; margin: 0 auto;">
                        <h4 class="mt-3 text-muted">No Product Found</h4>
                     </div>';
            return response()->json([
                'html' => $html,
                'count' => 0,
                'total_count' => $totalCount,
                'remaining_count' => 0,
                'has_more' => false,
                'exact_item' => $exactItem,
            ]);
        }

        $html = '';
        foreach ($products as $product) {
            $displayPrice = $product->display_price;
            $formattedPrice = fmod($displayPrice, 1.0) == 0.0
                ? number_format($displayPrice, 0, '.', '')
                : number_format($displayPrice, 2, '.', '');

            $actualStock = (int) $product->branch_stock;
            $isOutOfStock = $actualStock <= 0;
            $stockOut = $isOutOfStock ? 'stock__out' : '';

            $stockBadge = $isOutOfStock ? '
                <div class="stock-out-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.55); z-index: 8; border-radius: 12px; pointer-events: none;"></div>
                <div class="corner-ribbon-wrap">
                    <span class="corner-ribbon">Stock Out</span>
                </div>' : '';

            $pillStateClass = $actualStock <= 0 ? 'stock_zero' : ($actualStock <= 10 ? 'stock_low' : 'stock_ok');
            $mfgLabel = $product->is_manufacturer ? 'Mfg: ' : 'Stock: ';
            $stockRightHtml = '<span class="product_stock_pill ' . $pillStateClass . '" data-stock-pill="' . $product->id . '">' . $mfgLabel . $actualStock . '</span>';

            $rawDiscType = strtolower(trim((string) ($product->discount_type ?? '')));
            $hasValidDiscType = in_array($rawDiscType, ['percent', 'percentage', 'amount', 'fixed'], true);
            $normalizedDiscountType = in_array($rawDiscType, ['percent', 'percentage'], true) ? 'percentage' : 'fixed';
            $normalizedDiscountAmount = $hasValidDiscType ? max(0, (float) ($product->discount_amount ?? 0)) : 0;

            $discountBadgeHtml = '';
            if ($normalizedDiscountAmount > 0) {
                $formattedDiscVal = fmod($normalizedDiscountAmount, 1.0) == 0.0
                    ? number_format($normalizedDiscountAmount, 0, '.', '')
                    : rtrim(rtrim(number_format($normalizedDiscountAmount, 2, '.', ''), '0'), '.');

                if ($normalizedDiscountType === 'percentage') {
                    $discountBadgeHtml = '<span class="product_discount_badge badge_percent" title="' . $formattedDiscVal . '% Discount">-' . $formattedDiscVal . '%</span>';
                } else {
                    $discountBadgeHtml = '<span class="product_discount_badge badge_fixed" title="Fixed Discount ' . $formattedDiscVal . ' ৳">-' . $formattedDiscVal . ' ৳</span>';
                }
            }

            $imageUrl = $product->featured_image
                ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($product->featured_image, '/'))
                : asset('images/no-image.png');

            $html .= '<div class="product__box ' . $stockOut . '" title="' . e($product->name) . '"
                        data-id="' . $product->id . '"
                        data-sku="' . e($product->model_no ?? '') . '"
                        data-name="' . e($product->name) . '"
                        data-image="' . $imageUrl . '"
                        data-price="' . $displayPrice . '"
                        data-stock="' . $actualStock . '"
                        data-actual-stock="' . $actualStock . '"
                        data-is-manufacturer="' . ($product->is_manufacturer ? 1 : 0) . '"
                        data-discount-type="' . $normalizedDiscountType . '"
                        data-discount-amount="' . $normalizedDiscountAmount . '">
                        ' . $stockBadge . '
                        ' . $discountBadgeHtml . '
                        <div class="product_thumb">
                            <img src="' . $imageUrl . '" alt="' . e($product->name) . '">
                        </div>
                        <h4 class="product_title">' . e($product->name) . '</h4>
                        <div class="product_meta_footer">
                            <span class="product_price">' . $formattedPrice . ' ৳</span>
                            ' . $stockRightHtml . '
                        </div>
                      </div>';
        }

        return response()->json([
            'html' => $html,
            'count' => $products->count(),
            'total_count' => $totalCount,
            'remaining_count' => $remainingCount,
            'has_more' => $hasMore,
            'exact_item' => $exactItem,
        ]);
    }

    public function getPosRecentOrders()
    {
        $branchId = (int) auth('branch')->user()->branch_id;

        $orders = PosOrder::with('customer')
            ->where('branch_id', $branchId)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer->name ?? 'Walk-in Customer',
                    'customer_phone' => $order->customer->phone ?? '',
                    'payable_amount' => number_format((float) $order->payable_amount, 2),
                    'paid_amount' => number_format((float) $order->paid_amount, 2),
                    'due_amount' => number_format((float) $order->due_amount, 2),
                    'has_due' => (float) $order->due_amount > 0,
                    'payment_method' => ucfirst((string) $order->payment_method),
                    'order_status' => $order->order_status,
                    'order_date' => $order->order_date ? date('d M Y', strtotime($order->order_date)) : '',
                    'show_url' => route('branch.pos-order.show', $order->id),
                    'pdf_url' => route('branch.pos-order.export-pdf', $order->id),
                ];
            });

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ]);
    }

    public function getPosSubcategories($id)
    {
        return response()->json(
            SubCategory::where('category_id', (int) $id)->where('status', 1)->get()
        );
    }

    public function storeCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30|unique:customers,phone',
            'email' => 'nullable|email|max:120',
        ]);

        $customer = Customer::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => $validated['email'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ],
        ]);
    }

    public function storeOrder(Request $request)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $validated = $request->validate([
            'customer_id' => 'nullable|integer|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.discountType' => 'nullable|string',
            'items.*.discountAmount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'extra_discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:1000',
            'staff_note' => 'nullable|string|max:1000',
        ]);

        // Strict branch stock availability check (NO manufacture bypass in sub-branches!)
        $stockErrors = $this->stockService->validateAvailability(
            $validated['items'],
            $branchId,
            allowManufactureBypass: false
        );

        if (!empty($stockErrors)) {
            return response()->json([
                'success' => false,
                'message' => implode(' ', $stockErrors),
            ], 422);
        }

        try {
            $promoService = app(PromotionalDiscountService::class);
            $promoCalc = $promoService->calculateForItems(collect($validated['items'])->map(function ($it) {
                return [
                    'product_id' => (int) $it['id'],
                    'quantity' => max(1, (float) ($it['quantity'] ?? 1)),
                    'unit_price' => max(0, (float) ($it['price'] ?? 0)),
                ];
            })->all(), now());

            $promotionalDiscount = (float) ($promoCalc['total'] ?? 0);

            $order = DB::transaction(function () use ($validated, $request, $branchId, $branchUser, $promoCalc, $promotionalDiscount) {
                $computedSubtotal = 0.0;
                $computedProductDiscount = 0.0;
                $prepared = [];

                foreach ($validated['items'] as $itemIndex => $item) {
                    $qty = max(1, (float) ($item['quantity'] ?? 1));
                    $price = max(0, (float) ($item['price'] ?? 0));
                    $lineGross = round($qty * $price, 2);

                    if (isset($item['discountAmount'])) {
                        $dtype = strtolower((string) ($item['discountType'] ?? 'fixed'));
                        $damount = max(0, (float) $item['discountAmount']);
                        if ($dtype === 'percentage' || $dtype === 'percent') {
                            $lineDiscount = round($lineGross * (min(100, $damount) / 100), 2);
                        } else {
                            $lineDiscount = round($damount, 2);
                        }
                    } else {
                        $lineDiscount = round((float) ($item['discount'] ?? 0), 2);
                    }

                    $lineDiscount = min($lineGross, max(0, $lineDiscount));
                    $lineNetSubtotal = round($lineGross - $lineDiscount, 2);

                    $computedSubtotal += $lineGross;
                    $computedProductDiscount += $lineDiscount;

                    $prepared[] = [
                        'product_id' => (int) $item['id'],
                        'product_name' => $item['name'],
                        'unit_price' => $price,
                        'quantity' => $qty,
                        'discount' => $lineDiscount,
                        'promotional_discount' => (float) ($promoCalc['lines'][$itemIndex]['discount'] ?? 0),
                        'subtotal' => $lineNetSubtotal,
                    ];
                }

                $subtotal = round($computedSubtotal, 2);
                $computedProductDiscount = round($computedProductDiscount, 2);

                if ($request->has('extra_discount_amount')) {
                    $extraDiscountAmount = max(0, (float) $request->input('extra_discount_amount', 0));
                    $totalDiscount = min($subtotal, round($computedProductDiscount + $extraDiscountAmount, 2));
                } else {
                    $totalDiscount = min($subtotal, max($computedProductDiscount, round((float) ($request->discount_amount ?? 0), 2)));
                }

                $payable = max(0, round($subtotal - $totalDiscount - $promotionalDiscount, 2));
                $tendered = max(0, (float) ($request->paid_amount ?? 0));
                $paid = min($payable, round($tendered, 2));
                $due = max(0, round($payable - $paid, 2));

                $order = PosOrder::create([
                    'branch_id' => $branchId,
                    'order_number' => PosOrder::generateOrderNumber($branchId),
                    'customer_id' => $validated['customer_id'] ?? null,
                    'total_amount' => $subtotal,
                    'discount_amount' => $totalDiscount,
                    'promotional_discount' => $promotionalDiscount,
                    'payable_amount' => $payable,
                    'paid_amount' => $paid,
                    'due_amount' => $due,
                    'payment_method' => $request->payment_method ?? 'Cash',
                    'payment_status' => ($due <= 0) ? 'paid' : ($paid > 0 ? 'partial' : 'due'),
                    'order_status' => 'completed',
                    'note' => $request->note,
                    'staff_note' => $request->staff_note,
                    'created_by' => null,
                    'branch_user_id' => $branchUser->id,
                    'order_date' => now(),
                ]);

                foreach ($prepared as $line) {
                    PosOrderItem::create([
                        'pos_order_id' => $order->id,
                        'product_id' => $line['product_id'],
                        'product_name' => $line['product_name'],
                        'unit_price' => $line['unit_price'],
                        'quantity' => $line['quantity'],
                        'discount' => $line['discount'],
                        'promotional_discount' => $line['promotional_discount'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    $this->stockService->recordOut(
                        productId: $line['product_id'],
                        quantity: $line['quantity'],
                        sourceType: 'pos_order',
                        sourceId: $order->id,
                        reference: $order->order_number,
                        note: "Branch POS sale: {$order->order_number}",
                        userId: $branchUser->id,
                        enforceAvailability: true,
                        branchId: $branchId,
                        allowManufactureBypass: false
                    );
                }

                OrderActivityService::logCreated(
                    order: $order,
                    remarks: $request->staff_note ?: $request->note,
                    properties: [
                        'branch_id'      => $branchId,
                        'total_amount'   => (float) $order->total_amount,
                        'payable_amount' => (float) $order->payable_amount,
                        'paid_amount'    => (float) $order->paid_amount,
                        'due_amount'     => (float) $order->due_amount,
                        'payment_method' => $order->payment_method,
                        'items_count'    => count($prepared),
                    ]
                );

                if ($order->paid_amount > 0) {
                    OrderActivityService::logPayment(
                        order: $order,
                        amount: $order->paid_amount,
                        method: $order->payment_method ?? 'Cash',
                        remarks: 'Initial payment recorded during Branch POS checkout.'
                    );
                }

                // Clear branch POS session cart after successful order
                session()->forget(['branch_pos_cart_' . $branchId, 'branch_pos_cart_version_' . $branchId]);

                return $order;
            });

            return response()->json([
                'success' => true,
                'message' => "Order {$order->order_number} placed successfully!",
                'order_id' => $order->id,
                'show_url' => route('branch.pos-order.show', $order->id),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->implode(' '),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to place order: ' . $e->getMessage(),
            ], 500);
        }
    }

    protected function buildFilteredOrdersQuery(Request $request, int $branchId)
    {
        $query = PosOrder::with(['customer', 'branchUser'])
            ->where('branch_id', $branchId)
            ->latest('id');

        if ($request->boolean('due_only')) {
            $query->where('due_amount', '>', 0)->where('order_status', '!=', 'cancelled');
        }
        if ($request->filled('order_number')) {
            $query->where('order_number', 'LIKE', '%' . trim($request->order_number) . '%');
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween(DB::raw('DATE(order_date)'), [$request->start_date, $request->end_date]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }
        $statusFilter = $request->input('status') ?: $request->input('order_status');
        if (!empty($statusFilter)) {
            $query->where('order_status', $statusFilter);
        }

        return $query;
    }

    public function ordersIndex(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        if ($request->ajax()) {
            $query = $this->buildFilteredOrdersQuery($request, $branchId);

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $s = trim((string) $request->input('search.value', ''));
                    if ($s !== '') {
                        $q->where(function ($sq) use ($s) {
                            $sq->where('order_number', 'LIKE', "%{$s}%")
                               ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'LIKE', "%{$s}%")->orWhere('phone', 'LIKE', "%{$s}%"));
                        });
                    }
                })
                ->editColumn('order_number', fn ($o) => '<strong>' . e($o->order_number) . '</strong>')
                ->editColumn('order_date', fn ($o) => $o->order_date?->format('d M Y') ?? '-')
                ->addColumn('customer_name', fn ($o) => e($o->customer?->name ?? 'Walk-in') . ($o->customer?->phone ? '<br><small class="text-muted">' . e($o->customer->phone) . '</small>' : ''))
                ->editColumn('payable_amount', fn ($o) => '<strong>৳' . number_format((float) $o->payable_amount, 2) . '</strong>')
                ->editColumn('paid_amount', fn ($o) => '<span class="text-success">৳' . number_format((float) $o->paid_amount, 2) . '</span>')
                ->editColumn('due_amount', fn ($o) => '<span class="text-danger">৳' . number_format((float) $o->due_amount, 2) . '</span>')
                ->addColumn('status_badge', fn ($o) => '<span class="badge badge-light-' . ($o->order_status === 'completed' ? 'success' : ($o->order_status === 'cancelled' ? 'danger' : 'warning')) . '">' . ucfirst($o->order_status) . '</span>')
                ->addColumn('action', function ($o) {
                    $showUrl = route('branch.pos-order.show', $o->id);
                    return '<div class="d-inline-flex align-items-center text-nowrap">'
                         . '<a href="' . $showUrl . '" class="btn btn-sm btn-outline-info mr-25" title="View">View</a>'
                         . '<button type="button" class="btn btn-sm btn-outline-primary mr-25 btn-direct-print" data-url="' . $showUrl . '" title="Print Invoice">Print</button>'
                         . '<a href="' . route('branch.pos-order.export-pdf', $o->id) . '" class="btn btn-sm btn-outline-secondary" title="Download PDF">PDF</a>'
                         . '</div>';
                })
                ->rawColumns(['order_number', 'customer_name', 'payable_amount', 'paid_amount', 'due_amount', 'status_badge', 'action'])
                ->make(true);
        }

        $dueOnly = false;
        return view('branch.pos_order.index', compact('dueOnly'));
    }

    public function dueList(Request $request)
    {
        if ($request->ajax()) {
            $request->merge(['due_only' => 1]);
            return $this->ordersIndex($request);
        }

        $dueOnly = true;
        return view('branch.pos_order.index', compact('dueOnly'));
    }

    public function exportPdf(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $order = PosOrder::with(['customer', 'items.product', 'creator', 'branchUser', 'branch'])
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $pdf = Pdf::loadView('admin.pos-order.pdf', compact('order'));
        return $pdf->download('POS-Invoice-' . $order->order_number . '.pdf');
    }

    public function exportListPdf(Request $request)
    {
        $branchUser = auth('branch')->user();
        $branch = $branchUser->branch;
        $branchId = (int) $branchUser->branch_id;
        $orders = $this->buildFilteredOrdersQuery($request, $branchId)->with('branch')->get();

        $pdf = Pdf::loadView('admin.pos-order.list_pdf', compact('orders', 'branch'))
            ->setPaper('a4', 'landscape');
        return $pdf->download('branch_pos_orders_' . date('Y-m-d') . '.pdf');
    }

    public function exportListExcel(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $orders = $this->buildFilteredOrdersQuery($request, $branchId)->get();
        $fileName = 'branch_pos_orders_' . date('Y-m-d') . '.csv';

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

    public function orderShow(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $order = PosOrder::with(['customer', 'items.product', 'branchUser', 'branch'])
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        return view('branch.pos_order.show', compact('order'));
    }

    public function orderCancel(string $id)
    {
        $branchUser = auth('branch')->user();
        $branchId = (int) $branchUser->branch_id;

        $order = PosOrder::with('items')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        if ($order->order_status === 'cancelled') {
            Toastr::info('Order is already cancelled.', 'Info');
            return back();
        }

        DB::transaction(function () use ($order, $branchId, $branchUser) {
            foreach ($order->items as $item) {
                $this->stockService->recordReversal(
                    productId: $item->product_id,
                    quantity: (float) $item->quantity,
                    sourceType: 'pos_order_cancel',
                    sourceId: $order->id,
                    reference: $order->order_number,
                    note: "Branch POS order cancelled: {$order->order_number}",
                    userId: $branchUser->id,
                    branchId: $branchId
                );
            }

            $order->order_status = 'cancelled';
            $order->save();
        });

        Toastr::success("Order {$order->order_number} cancelled & branch stock restored.", 'Success');
        return back();
    }
}
