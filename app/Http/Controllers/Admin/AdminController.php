<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Admin;
use App\Services\DashboardAnalyticsService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class AdminController extends Controller
{

    public function __construct()
    {
        $this->middleware('can:dashboard.list')->only(['dashboard']);
        $this->middleware('can:user.list')->only('allUser');
        $this->middleware('can:user.create')->only(['userCreate', 'storeAdminUser']);
        $this->middleware('can:user.edit')->only(['editAdminUser', 'updateAdminUser']);
        $this->middleware('can:user.restore')->only(['adminUserRestore']);
        $this->middleware('can:user.force-delete')->only(['adminUserDelete']);
        $this->middleware('can:user.delete')->only(['trashAdminUser']);
        $this->middleware('can:user.deleted-list')->only(['adminUserDeleted']);
        $this->middleware('can:pos_order.create')->only(['pos', 'savePosCart', 'getPosProducts', 'getPosRecentOrders', 'getPosSubcategories']);
        $this->middleware('can:stock_adjustment.create')->only(['updatePosStock']);
    }

    public function allUser()
    {
        if (\request()->ajax()) {
            $admins = Admin::get();
            return DataTables::of($admins)
                ->addIndexColumn()
                ->addColumn('roles', function ($admin) {
                    $button = '';
                    foreach ($admin->getRoleNames() as $role) {
                        $button .= '<span class="badge badge-info mr-1">' . $role . '</span>';
                    }
                    return $button;
                })
                ->addColumn('action', function ($admin) {
                    if ($admin->hasRole('Super Admin') or auth('admin')->user()->id == $admin->id) {
                         return "N/A";
                    } else {
                        return view('admin.access_control.user.action-column', compact('admin'));
                    }
                })
                ->rawColumns(['action','roles'])
                ->tojson();
        }
        return view('admin.access_control.user.index');
    }
    public function userCreate(){
        $roles = Role::where(['guard_name' => 'admin'])->where('id', '!=', 2)->get();
        return view('admin.access_control.user.create',compact('roles'));
    }
    public function storeAdminUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:64',
            'phone_number' => 'required|bail|numeric|digits:11|regex:/^(?:\+?88)?01[3-9]\d{8}$/|unique:admins,phone_number',
            'email' => 'required|string|max:32|unique:admins,email',
            'password' => 'required|confirmed|string|min:8|max:32',
        ]);
        $admin = Admin::create([
            'name' => trim($request->input('name')),
            'phone_number' => trim($request->input('phone_number')),
            'email' => trim(strtolower($request->input('email'))),
            'password' => Hash::make($request->input('password')),
        ]);
        if ($request->roles) {
            $admin->assignRole($request->roles);
        }
        Toastr::success('Update successfully!','Success');
        return redirect()->route('admin.user');
    }

    public function editAdminUser(Request $request, $id)
    {
        try {
            $admin = Admin::findOrFail(decrypt($id));
            if ($admin->hasRole(config('admin_permissions.super_admin_role', 'Super Admin')) || auth('admin')->id() === $admin->id) {
                abort(403, 'Cannot edit this admin account.');
            }
            $roles = Role::where('guard_name', 'admin')->where('name', '!=', config('admin_permissions.super_admin_role', 'Super Admin'))->get();
            return view('admin.access_control.user.edit', compact('admin', 'roles'));
        } catch (DecryptException $e) {
            abort(404);
        }
    }

    public function updateAdminUser(Request $request, $id)
    {
        try {
            $decrypt = decrypt($id);
            $admin = Admin::findOrFail($decrypt);
            if ($admin->hasRole(config('admin_permissions.super_admin_role', 'Super Admin')) || auth('admin')->id() === $admin->id) {
                abort(403, 'Cannot modify this admin account.');
            }

            $request->validate([
                'roles' => 'required',
                'name' => 'required|string|max:64',
                'phone_number' => "required|bail|numeric|digits:11|regex:/^(?:\+?88)?01[3-9]\d{8}$/|unique:admins,phone_number,$decrypt",
                'email' =>  "required|string|max:32|unique:admins,email,$decrypt",
                'password' => 'nullable|confirmed|string|min:8|max:32',
            ]);

            $payload = [
                'name' => trim($request->input('name')),
                'phone_number' => trim($request->input('phone_number')),
                'email' => trim(strtolower($request->input('email'))),
            ];
            if ($request->filled('password')) {
                $payload['password'] = Hash::make($request->input('password'));
            }

            $admin->update($payload);
            if ($request->roles) {
                $admin->syncRoles($request->roles);
            }
            Toastr::success('User info updated successfully!','Success');
            return back();
        } catch (DecryptException $e) {
            abort(404);
        }
    }

    public function trashAdminUser($id)
    {
        try {
            $admin = Admin::findOrFail(decrypt($id));
            if ($admin->hasRole(config('admin_permissions.super_admin_role', 'Super Admin')) || auth('admin')->id() === $admin->id) {
                abort(403, 'Cannot delete this admin account.');
            }
            $name = $admin->name;
            $admin->delete();
            Toastr::success($name . ' info deleted successfully!','Success');
            return back();
        } catch (DecryptException $e) {
            abort(404);
        }
    }

    public function adminUserDeleted()
    {
        if (\request()->ajax()) {
            $admins = Admin::onlyTrashed()->with('deletedByUser')->latest('deleted_at')->get();
            return DataTables::of($admins)
                ->addIndexColumn()
                ->addColumn('roles', function ($admin) {
                    $button = '';
                    foreach ($admin->getRoleNames() as $role) {
                        $button .= '<span class="badge badge-info mr-1">' . $role . '</span>';
                    }
                    return $button;
                })
                ->addColumn('deleted_by_name', function ($admin) {
                    return e(optional($admin->deletedByUser)->name ?? '—');
                })
                ->addColumn('deleted_at_formatted', function ($admin) {
                    return $admin->deleted_at ? $admin->deleted_at->format('d M Y h:i A') : '—';
                })
                ->addColumn('action', function ($admin) {
                        return view('admin.access_control.user.trash_action', compact('admin'));
                })
                ->rawColumns(['action','roles'])
                ->tojson();
        }
        return view('admin.access_control.user.trash');
    }

    public function adminUserRestore($id)
    {
        try {
            $admin = Admin::withTrashed()->findOrFail(decrypt($id));
            $name = $admin->name;
            $admin->restore();
            Toastr::success('<strong>'.$name . '</strong> info restored successfully!','Success');
            return back();
        } catch (DecryptException $e) {
            abort(404);
        }
    }

    public function adminUserDelete($id)
    {
        try {
            $admin = Admin::withTrashed()->findOrFail(decrypt($id));
            $name = $admin->name;
            $admin->forceDelete();
            Toastr::success('<strong>'.$name . '</strong> info deleted successfully!','Success');
            return back();
        } catch (DecryptException $e) {
            abort(404);
        }
    }

    public function dashboard(DashboardAnalyticsService $analyticsService, \App\Services\BranchAnalyticsService $branchAnalytics)
    {
        $kpis = $analyticsService->getKpiMetrics();
        $monthlyTrends = $analyticsService->getMonthlyRevenueTrends((int) date('Y'));
        $financialHealth = $analyticsService->getFinancialHealth();
        $operations = $analyticsService->getOperationsAndInventory();
        $recentOrders = $analyticsService->getRecentOmnichannelOrders(8);
        $topProducts = $analyticsService->getTopProducts(5);
        $criticalInventory = $analyticsService->getCriticalInventory(6);
        $branchSummary = $branchAnalytics->getAllBranchesSummary();

        // Retain backward-compatible top-level keys
        $totalRevenue = $kpis['totalGrossRevenue'];
        $todayTotalRevenue = $kpis['todayRevenue'];
        $totalDue = $kpis['totalReceivableDue'];
        $salesCount = $kpis['totalOrdersCount'];
        $customerCount = \App\Models\Customer::count();
        $productCount = $operations['totalProducts'];

        return view('admin.dashboard', compact(
            'kpis',
            'monthlyTrends',
            'financialHealth',
            'operations',
            'recentOrders',
            'topProducts',
            'criticalInventory',
            'branchSummary',
            'totalRevenue',
            'todayTotalRevenue',
            'totalDue',
            'salesCount',
            'customerCount',
            'productCount'
        ));
    }

    public function pos()
    {
        $categories = \App\Models\Category::where('status', 1)->get();
        $customers = \App\Models\Customer::orderBy('name', 'asc')->get(['id', 'name', 'phone']);
        $promotionalOffers = app(\App\Services\PromotionalDiscountService::class)->activeOffersForFrontend();
        $posCart = session('pos_cart', []);

        if (is_array($posCart) && !empty($posCart)) {
            $productIds = collect($posCart)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
            $freshProducts = \App\Models\Product::whereIn('id', $productIds)
                ->get(['id', 'stock', 'is_manufacturer'])
                ->keyBy('id');

            foreach ($posCart as $key => &$cartItem) {
                $pid = (int) ($cartItem['id'] ?? $key);
                if ($freshProducts->has($pid)) {
                    $prod = $freshProducts->get($pid);
                    $isMfg = (bool) $prod->is_manufacturer;
                    $cartItem['isManufacturer'] = $isMfg;
                    $cartItem['stock'] = $isMfg ? 999999 : max(0, (int) $prod->stock);
                } else {
                    $cartItem['isManufacturer'] = !empty($cartItem['isManufacturer']);
                }

                $rawType = strtolower((string) ($cartItem['discountType'] ?? 'fixed'));
                $cartItem['discountType'] = in_array($rawType, ['percentage', 'percent'], true) ? 'percentage' : 'fixed';
                $cartItem['discountAmount'] = max(0, (float) ($cartItem['discountAmount'] ?? 0));
            }
            unset($cartItem);
        }

        return view('admin.pos.index', compact('categories', 'customers', 'promotionalOffers', 'posCart'));
    }

    /**
     * Keep the open POS cart on the admin session so a reload restores it
     * and logout or session expiry drops it.
     */
    public function savePosCart(Request $request)
    {
        $version = (int) $request->input('version', 0);
        if ($version < (int) session('pos_cart_version', 0)) {
            return response()->json(['success' => true, 'ignored' => true]);
        }

        $items = $request->input('cart', []);
        $clean = [];

        if (is_array($items)) {
            foreach ($items as $key => $item) {
                if (! is_array($item)) {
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
                $isMfg = filter_var($item['isManufacturer'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $clean[$productId] = [
                    'id' => $productId,
                    'name' => mb_substr((string) ($item['name'] ?? ''), 0, 255),
                    'image' => mb_substr((string) ($item['image'] ?? ''), 0, 500),
                    'price' => $price,
                    'quantity' => $quantity,
                    'stock' => $isMfg ? 999999 : max(0, (int) ($item['stock'] ?? 0)),
                    'isManufacturer' => $isMfg,
                    'discountType' => $normalizedType,
                    'discountAmount' => max(0, (float) ($item['discountAmount'] ?? 0)),
                ];
            }
        }

        session([
            'pos_cart' => $clean,
            'pos_cart_version' => $version,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Instant stock addition from POS cart popup (non-manufacture products only).
     */
    public function updatePosStock(Request $request, \App\Services\StockService $stockService)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'add_quantity' => 'required|integer|min:1|max:1000000',
            'note' => 'nullable|string|max:500',
        ]);

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $stockService) {
                $product = \App\Models\Product::lockForUpdate()->findOrFail($validated['product_id']);

                if ($product->is_manufacturer) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Manufacture product stock cannot be increased.',
                    ], 422);
                }

                $addQty = (int) $validated['add_quantity'];
                $reason = !empty($validated['note'])
                    ? trim($validated['note'])
                    : 'Instant stock addition from POS';

                $adjustment = \App\Models\StockAdjustment::create([
                    'product_id' => $product->id,
                    'quantity' => $addQty,
                    'type' => 'addition',
                    'adjustment_date' => now()->toDateString(),
                    'reason' => $reason,
                    'created_by' => auth('admin')->id() ?? auth()->id(),
                ]);

                $stockService->recordIn(
                    $product->id,
                    (float) $addQty,
                    'stock_adjustment',
                    $adjustment->id,
                    'ADJ-' . $adjustment->id,
                    $reason,
                    auth('admin')->id() ?? auth()->id()
                );

                $newStock = (int) $product->fresh()->stock;

                return response()->json([
                    'success' => true,
                    'message' => "Stock increased by +{$addQty} successfully!",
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

    public function getPosProducts(Request $request, \App\Services\ProductPriceCalculator $calculator)
    {
        $query = \App\Models\Product::with(['recipe.costSetting'])
            ->select('id', 'name', 'model_no', 'category_id', 'sub_category_id', 'featured_image', 'selling_price', 'stock', 'discount_type', 'discount_amount', 'is_manufacturer', 'status')
            ->where('status', 1);

        // Filter out non-manufacturer products without a valid positive selling price, and manufacturer products without a recipe
        $query->where(function ($q) {
            $q->where(function ($sub) {
                $sub->where('is_manufacturer', 0)
                    ->whereNotNull('selling_price')
                    ->where('selling_price', '>', 0);
            })->orWhere(function ($sub) {
                $sub->where('is_manufacturer', 1)
                    ->whereHas('recipe');
            });
        });

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->sub_category_id) {
            $query->where('sub_category_id', $request->sub_category_id);
        }

        $searchTerm = trim((string) $request->input('search', ''));
        if ($searchTerm !== '') {
            $query->where(function ($sq) use ($searchTerm) {
                $sq->where('name', 'LIKE', '%' . $searchTerm . '%')
                   ->orWhere('model_no', 'LIKE', '%' . $searchTerm . '%');
                if (ctype_digit($searchTerm)) {
                    $sq->orWhere('id', (int) $searchTerm);
                }
            });
        }

        // Calculate prices and filter out products with price <= 0
        $allProducts = $query->orderBy('id', 'desc')->get()->map(function ($product) use ($calculator) {
            $displayPrice = 0;
            if ($product->is_manufacturer) {
                try {
                    $calc = $calculator->calculate($product->id, null);
                    $displayPrice = (float) ($calc['retail_price'] ?? 0);
                } catch (\Exception $e) {
                    $displayPrice = (float) ($product->selling_price ?? 0);
                }
            } else {
                $displayPrice = (float) ($product->selling_price ?? 0);
            }
            $product->display_price = $displayPrice;
            return $product;
        })->filter(function ($product) {
            return $product->display_price > 0;
        })->values();

        // Support barcode / SKU Enter-to-add lookup
        $exactItem = null;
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
                $isMfg = (bool) $matched->is_manufacturer;
                $rawType = strtolower(trim((string) ($matched->discount_type ?? '')));
                $hasType = in_array($rawType, ['percent', 'percentage', 'amount', 'fixed'], true);
                $exactItem = [
                    'id' => $matched->id,
                    'name' => $matched->name,
                    'image' => $matched->featured_image ? asset(config('imagepath.product') . '/' . $matched->featured_image) : asset('images/no-image.png'),
                    'price' => (float) $matched->display_price,
                    'stock' => $isMfg ? 999999 : max(0, (int) $matched->stock),
                    'actualStock' => max(0, (int) $matched->stock),
                    'isManufacturer' => $isMfg,
                    'isOutOfStock' => (!$isMfg && (int) $matched->stock <= 0),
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

            $isManufacturer = (bool) $product->is_manufacturer;
            $actualStock = (int) ($product->stock ?? 0);

            // Manufacturer products always bypass stock check (made to order)
            $isOutOfStock = (!$isManufacturer && $actualStock <= 0);
            
            $stockOut = $isOutOfStock ? 'stock__out' : '';
            
            $stockBadge = $isOutOfStock ? '
                <div class="stock-out-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.55); z-index: 8; border-radius: 12px; pointer-events: none;"></div>
                <div class="corner-ribbon-wrap">
                    <span class="corner-ribbon">Stock Out</span>
                </div>' : '';

            if ($isManufacturer) {
                $stockRightHtml = '<span class="product_stock_pill stock_mfg" title="Manufacture Product (Made to Order)">Stock: Mfg</span>';
            } else {
                $pillStateClass = $actualStock <= 0 ? 'stock_zero' : ($actualStock <= 10 ? 'stock_low' : 'stock_ok');
                $stockRightHtml = '<span class="product_stock_pill ' . $pillStateClass . '" data-stock-pill="' . $product->id . '">Stock: ' . $actualStock . '</span>';
            }

            $rawDiscType = strtolower(trim((string) ($product->discount_type ?? '')));
            $hasValidDiscType = in_array($rawDiscType, ['percent', 'percentage', 'amount', 'fixed'], true);
            $normalizedDiscountType = in_array($rawDiscType, ['percent', 'percentage'], true)
                ? 'percentage'
                : 'fixed';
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
            
            $imageUrl = $product->featured_image ? asset(config('imagepath.product') . '/' . $product->featured_image) : asset('images/no-image.png');

            $html .= '<div class="product__box ' . $stockOut . '" title="' . e($product->name) . '"
                        data-id="' . $product->id . '"
                        data-sku="' . e($product->model_no ?? '') . '"
                        data-name="' . e($product->name) . '"
                        data-image="' . $imageUrl . '"
                        data-price="' . $displayPrice . '"
                        data-stock="' . ($isManufacturer ? 999999 : $actualStock) . '"
                        data-actual-stock="' . $actualStock . '"
                        data-is-manufacturer="' . ($isManufacturer ? 1 : 0) . '"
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
        $orders = \App\Models\PosOrder::with('customer')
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
                    'show_url' => route('admin.pos-order.show', $order->id),
                    'pdf_url' => route('admin.pos-order.export-pdf', $order->id),
                ];
            });

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ]);
    }

    public function getPosSubcategories($category_id)
    {
        $subcategories = \App\Models\SubCategory::where('category_id', $category_id)->where('status', 1)->get();
        return response()->json($subcategories);
    }


}
