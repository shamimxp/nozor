<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Category;
use App\Models\PosOrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Models\Unit;
use App\Traits\UploadAble;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class BranchProductController extends Controller
{
    use UploadAble;

    public function __construct()
    {
        $this->middleware('can:product.list')->only(['index', 'show', 'getSubCategories', 'getSubSubCategories']);
        $this->middleware('can:product.create')->only(['create', 'store']);
        $this->middleware('can:product.edit')->only(['edit', 'update']);
        $this->middleware('can:product.delete')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $branchId = (int) auth('branch')->user()->branch_id;

        if ($request->ajax()) {
            $query = BranchProduct::with(['product.category', 'product.subCategory', 'product.unit', 'product.recipe.costSetting'])
                ->where('branch_id', $branchId)
                ->whereHas('product');

            if ($request->filled('category_id')) {
                $query->whereHas('product', fn ($q) => $q->where('category_id', (int) $request->category_id));
            }
            if ($request->filled('sub_category_id')) {
                $query->whereHas('product', fn ($q) => $q->where('sub_category_id', (int) $request->sub_category_id));
            }
            if ($request->filled('product_type')) {
                $isMfg = $request->product_type === 'manufacture' ? 1 : 0;
                $query->whereHas('product', fn ($q) => $q->where('is_manufacturer', $isMfg));
            }
            if ($request->filled('origin')) {
                if ($request->origin === 'owned') {
                    $query->whereHas('product', fn ($q) => $q->where('branch_id', $branchId));
                } elseif ($request->origin === 'assigned') {
                    $query->whereHas('product', fn ($q) => $q->where('branch_id', '!=', $branchId));
                }
            }
            if ($request->filled('stock_status')) {
                if ($request->stock_status === 'in_stock') {
                    $query->where('stock', '>', 5);
                } elseif ($request->stock_status === 'low_stock') {
                    $query->where('stock', '>', 0)->where('stock', '<=', 5);
                } elseif ($request->stock_status === 'out_of_stock') {
                    $query->where('stock', '<=', 0);
                }
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status === '1' ? 1 : 0);
            }

            $user = auth('branch')->user();
            $canEdit = $user->can('product.edit') && $this->isMainBranch();

            return DataTables::of($query)
                ->addIndexColumn()
                ->filter(function ($q) use ($request) {
                    $search = trim((string) $request->input('search.value', ''));
                    if ($search !== '') {
                        $q->whereHas('product', function ($pq) use ($search) {
                            $pq->where('name', 'LIKE', "%{$search}%")
                               ->orWhere('model_no', 'LIKE', "%{$search}%")
                               ->orWhereHas('category', fn ($cq) => $cq->where('name', 'LIKE', "%{$search}%"));
                        });
                    }
                })
                ->addColumn('product_info', function (BranchProduct $bp) {
                    $p = $bp->product;
                    $img = ($p && $p->featured_image)
                        ? asset(trim(config('imagepath.product'), '/') . '/' . ltrim($p->featured_image, '/'))
                        : asset('images/no-image.png');
                    $fallback = asset('images/no-image.png');
                    $mfgBadge = $p->is_manufacturer ? ' <span class="badge badge-light-info">Mfg</span>' : '';
                    $sku = $p->model_no ? '<br><small class="text-muted">SKU: ' . e($p->model_no) . '</small>' : '';
                    return '<div class="d-flex align-items-center">'
                        . '<img src="' . e($img) . '" width="38" height="38" class="mr-1" style="border-radius:6px;object-fit:cover;border:1px solid #e5e7eb;flex-shrink:0;" onerror="this.src=\'' . e($fallback) . '\'">'
                        . '<div><strong>' . e($p->name) . '</strong>' . $mfgBadge . $sku . '</div>'
                        . '</div>';
                })
                ->addColumn('category_name', function (BranchProduct $bp) {
                    $p = $bp->product;
                    $cat = e($p->category?->name ?? '-');
                    $sub = $p->subCategory ? '<br><small class="text-muted">' . e($p->subCategory->name) . '</small>' : '';
                    return $cat . $sub;
                })
                ->addColumn('origin_badge', function (BranchProduct $bp) use ($branchId) {
                    return (int) $bp->product->branch_id === $branchId
                        ? '<span class="badge badge-light-primary">Branch Owned</span>'
                        : '<span class="badge badge-light-secondary">Assigned</span>';
                })
                ->addColumn('stock_badge', function (BranchProduct $bp) {
                    $stk = (float) $bp->stock;
                    $cls = $stk <= 0 ? 'danger' : ($stk <= 5 ? 'warning' : 'success');
                    $unit = e($bp->product->unit?->name ?? '');
                    return '<span class="badge badge-light-' . $cls . ' font-weight-bold">' . number_format($stk, 2) . ($unit ? ' ' . $unit : '') . '</span>';
                })
                ->addColumn('price_formatted', function (BranchProduct $bp) {
                    $price = $bp->effective_selling_price;
                    if ($bp->product->is_manufacturer) {
                        if ($price > 0) {
                            return '<strong>৳' . number_format($price, 2) . '</strong><br><small class="text-info">Mfg Customer Price</small>';
                        }
                        return '<span class="text-muted">৳0.00</span><br><small class="text-warning">No Recipe Price</small>';
                    }
                    return '<strong>৳' . number_format($price, 2) . '</strong>';
                })
                ->addColumn('status_badge', function (BranchProduct $bp) {
                    return $bp->status
                        ? '<span class="badge badge-light-success">Active</span>'
                        : '<span class="badge badge-light-danger">Inactive</span>';
                })
                ->addColumn('action', function (BranchProduct $bp) use ($canEdit) {
                    $btns = '<a href="' . route('branch.product.show', $bp->id) . '" class="btn btn-sm btn-outline-info mr-25">View</a>';
                    if ($canEdit) {
                        $btns .= '<a href="' . route('branch.product.edit', $bp->id) . '" class="btn btn-sm btn-outline-primary">Edit</a>';
                    }
                    return $btns;
                })
                ->rawColumns(['product_info', 'category_name', 'origin_badge', 'stock_badge', 'price_formatted', 'status_badge', 'action'])
                ->make(true);
        }

        $categories = Category::where('status', 1)->orderBy('name')->get();
        return view('branch.product.index', compact('categories', 'branchId'));
    }

    public function create()
    {
        $categories = Category::where('status', 1)->orderBy('name')->get();
        $units = Unit::where('status', 1)->orderBy('name')->get();
        return view('branch.product.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        // Strictly block manufacture product creation from Branch panel
        if ($request->boolean('is_manufacturer')) {
            return back()->withErrors(['is_manufacturer' => 'Branches are not allowed to add manufacture products.'])->withInput();
        }

        $branchId = (int) auth('branch')->user()->branch_id;

        $validated = $request->validate([
            'name' => 'required|string|max:190',
            'model_no' => 'nullable|string|max:100',
            'category_id' => 'required|integer|exists:categories,id',
            'sub_category_id' => 'nullable|integer|exists:sub_categories,id',
            'sub_sub_category_id' => 'nullable|integer|exists:sub_sub_categories,id',
            'unit_id' => 'required|integer|exists:units,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:fixed,percentage',
            'discount_amount' => 'nullable|numeric|min:0',
            'short_description' => 'nullable|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-b' . $branchId . '-' . $counter++;
        }

        $featuredImage = null;
        if ($request->hasFile('featured_image')) {
            $featuredImage = $this->uploadOne($request->file('featured_image'), 600, 600, config('imagepath.product'));
        }

        DB::transaction(function () use ($validated, $branchId, $slug, $featuredImage, $request) {
            $product = Product::create([
                'branch_id' => $branchId,
                'name' => trim($validated['name']),
                'model_no' => $validated['model_no'] ?? null,
                'slug' => $slug,
                'category_id' => $validated['category_id'],
                'sub_category_id' => $validated['sub_category_id'] ?? null,
                'sub_sub_category_id' => $validated['sub_sub_category_id'] ?? null,
                'unit_id' => $validated['unit_id'],
                'cost_price' => $validated['cost_price'],
                'selling_price' => $validated['selling_price'],
                'discount_type' => $validated['discount_type'] ?? null,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'short_description' => $validated['short_description'] ?? null,
                'featured_image' => $featuredImage,
                'stock' => 0,
                'is_manufacturer' => 0, // Strictly enforced!
                'dealer_show' => 0,
                'customer_show' => 0,
                'status' => $request->boolean('status', true) ? 1 : 0,
            ]);

            BranchProduct::updateOrCreate(
                ['branch_id' => $branchId, 'product_id' => $product->id],
                [
                    'stock' => 0,
                    'selling_price' => $validated['selling_price'],
                    'cost_price' => $validated['cost_price'],
                    'status' => $request->boolean('status', true),
                ]
            );
        });

        Toastr::success('Product created successfully!', 'Success');
        return redirect()->route('branch.product.index');
    }

    public function show(string $id)
    {
        $branchId = (int) auth('branch')->user()->branch_id;
        $branchProduct = BranchProduct::with([
            'product.category',
            'product.subCategory',
            'product.subSubCategory',
            'product.unit',
            'product.gallery',
            'product.attributes.attribute',
            'product.variations',
            'product.recipe.costSetting',
            'assignedBy',
        ])
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $product = $branchProduct->product;

        $effectivePrice = $branchProduct->effective_selling_price;
        $effectiveCost = $branchProduct->effective_cost_price;

        $branchSalesQty = (float) PosOrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('branch_id', $branchId)->where('order_status', '!=', 'cancelled'))
            ->sum('quantity');

        $branchSalesRevenue = (float) PosOrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('branch_id', $branchId)->where('order_status', '!=', 'cancelled'))
            ->sum('subtotal');

        $recentStockLogs = Stock::where('branch_id', $branchId)
            ->where('product_id', $product->id)
            ->latest('id')
            ->limit(10)
            ->get();

        $isMainBranch = $this->isMainBranch();

        return view('branch.product.show', compact(
            'branchProduct',
            'product',
            'branchId',
            'isMainBranch',
            'effectivePrice',
            'effectiveCost',
            'branchSalesQty',
            'branchSalesRevenue',
            'recentStockLogs'
        ));
    }

    private function isMainBranch(): bool
    {
        $branch = auth('branch')->user()?->branch;

        return (bool) ($branch && ($branch->is_main || (int) $branch->id === Branch::MAIN_BRANCH_ID));
    }

    public function edit(string $id)
    {
        if (!$this->isMainBranch()) {
            abort(403, 'Only Main Branch is allowed to edit products.');
        }

        $branchId = (int) auth('branch')->user()->branch_id;
        $isMainBranch = true;
        $branchProduct = BranchProduct::with('product')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $product = $branchProduct->product;
        $isOwnProduct = (int) $product->branch_id === $branchId;

        $categories = Category::where('status', 1)->orderBy('name')->get();
        $subCategories = $product->category_id ? SubCategory::where('category_id', $product->category_id)->get() : collect();
        $subSubCategories = $product->sub_category_id ? SubSubCategory::where('sub_category_id', $product->sub_category_id)->get() : collect();
        $units = Unit::where('status', 1)->orderBy('name')->get();

        return view('branch.product.edit', compact('branchProduct', 'product', 'isOwnProduct', 'isMainBranch', 'categories', 'subCategories', 'subSubCategories', 'units'));
    }

    public function update(Request $request, string $id)
    {
        if (!$this->isMainBranch()) {
            abort(403, 'Only Main Branch is allowed to update products.');
        }

        if ($request->boolean('is_manufacturer')) {
            return back()->withErrors(['is_manufacturer' => 'Branches cannot set a product as manufacture product.'])->withInput();
        }

        $branchId = (int) auth('branch')->user()->branch_id;
        $isMainBranch = true;
        $branchProduct = BranchProduct::with('product')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $product = $branchProduct->product;
        $isOwnProduct = (int) $product->branch_id === $branchId;

        if ($isOwnProduct) {
            $rules = [
                'name' => 'required|string|max:190',
                'model_no' => 'nullable|string|max:100',
                'category_id' => 'required|integer|exists:categories,id',
                'sub_category_id' => 'nullable|integer|exists:sub_categories,id',
                'sub_sub_category_id' => 'nullable|integer|exists:sub_sub_categories,id',
                'unit_id' => 'required|integer|exists:units,id',
                'discount_type' => 'nullable|in:fixed,percentage',
                'discount_amount' => 'nullable|numeric|min:0',
                'short_description' => 'nullable|string',
                'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'status' => 'nullable|boolean',
            ];

            if ($isMainBranch) {
                $rules['cost_price'] = 'required|numeric|min:0';
                $rules['selling_price'] = 'required|numeric|min:0';
            }

            $validated = $request->validate($rules);

            $updateData = [
                'name' => trim($validated['name']),
                'model_no' => $validated['model_no'] ?? null,
                'category_id' => $validated['category_id'],
                'sub_category_id' => $validated['sub_category_id'] ?? null,
                'sub_sub_category_id' => $validated['sub_sub_category_id'] ?? null,
                'unit_id' => $validated['unit_id'],
                'discount_type' => $validated['discount_type'] ?? null,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'short_description' => $validated['short_description'] ?? null,
                'is_manufacturer' => 0,
                'status' => $request->boolean('status', true) ? 1 : 0,
            ];

            $branchUpdateData = [
                'status' => $request->boolean('status', true),
            ];

            // Only Main Branch is allowed to edit/update product prices
            if ($isMainBranch) {
                $updateData['cost_price'] = $validated['cost_price'];
                $updateData['selling_price'] = $validated['selling_price'];
                $branchUpdateData['selling_price'] = $validated['selling_price'];
                $branchUpdateData['cost_price'] = $validated['cost_price'];
            }

            if ($request->hasFile('featured_image')) {
                $updateData['featured_image'] = $this->uploadOne($request->file('featured_image'), 600, 600, config('imagepath.product'));
            }

            $product->update($updateData);
            $branchProduct->update($branchUpdateData);
        } else {
            // Assigned product: manufacture products always use recipe customer price;
            // standard products allow Main Branch to update price, other branches only status
            $canUpdatePrice = $isMainBranch && !$product->is_manufacturer;
            $rules = [
                'status' => 'nullable|boolean',
            ];
            if ($canUpdatePrice) {
                $rules['selling_price'] = 'nullable|numeric|min:0';
            }

            $validated = $request->validate($rules);

            $branchUpdateData = [
                'status' => $request->boolean('status', true),
            ];
            if ($canUpdatePrice) {
                $branchUpdateData['selling_price'] = $validated['selling_price'] ?? null;
            }

            $branchProduct->update($branchUpdateData);
        }

        Toastr::success('Product updated successfully!', 'Success');
        return redirect()->route('branch.product.index');
    }

    public function destroy(string $id)
    {
        abort(403, 'Deleting products is not allowed from Branch panel.');
    }

    public function getSubCategories(int $categoryId)
    {
        return response()->json(
            SubCategory::where('category_id', $categoryId)->where('status', 1)->orderBy('name')->get(['id', 'name'])
        );
    }

    public function getSubSubCategories(int $subCategoryId)
    {
        return response()->json(
            SubSubCategory::where('sub_category_id', $subCategoryId)->where('status', 1)->orderBy('name')->get(['id', 'name'])
        );
    }
}
