<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Support\Code128;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Models\RawMaterialProduct;
use App\Services\Deletion\SoftDeleteService;
use App\Services\ProductPriceCalculator;
use App\Services\ProductRecipeWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use App\Traits\UploadAble;

class ProductController extends Controller
{
    use UploadAble;
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'product';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('product', [
            'product.list' => ['outOfStock', 'getSubCategory', 'getSubSubCategory'],
            'product.create' => ['duplicate', 'duplicateStore'],
            'product.show' => ['barcode', 'barcodePdf', 'sticker', 'stickerPdf'],
            'product.edit' => [
                'getStatus',
                'getFeaturedStatus',
                'updateVisibility',
                'getManufacturerStatus',
                'updatePriceStock',
            ],
        ]);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Product::with(['category', 'subCategory', 'subSubCategory', 'recipe'])->latest();

            if ($request->name) {
                $query->where('name', 'LIKE', '%' . $request->name . '%');
            }
            if ($request->category_id) {
                $query->where('category_id', $request->category_id);
            }
            if ($request->sub_category_id) {
                $query->where('sub_category_id', $request->sub_category_id);
            }
            if ($request->sub_sub_category_id) {
                $query->where('sub_sub_category_id', $request->sub_sub_category_id);
            }
            if ($request->status != '') {
                $query->where('status', $request->status);
            }

            return $this->productDataTable($query);
        }
        $categories = Category::where('status', 1)->get();
        return view('admin.product.index', compact('categories'));
    }

    public function outOfStock(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::with(['category', 'subCategory', 'subSubCategory', 'recipe'])
                               ->where('stock', '<=', 0)
                               ->where('is_manufacturer', 0)
                               ->latest()
                               ->get();
            return $this->productDataTable($products);
        }
        return view('admin.product.out_of_stock');
    }

    private function productDataTable($products)
    {
        $calculator = app(ProductPriceCalculator::class);

        return DataTables::of($products)
            ->addIndexColumn()
            ->addColumn('product', function ($row) {
                $url = $row->featured_image ? asset(config('imagepath.product') . $row->featured_image) : asset('images/no-image.png');
                $model = $row->model_no ? '<span class="product-meta-model">Model: ' . e($row->model_no) . '</span>' : '';
                return '<div class="product-info-cell">
                            <img src="' . $url . '" class="product-thumb-img" alt="' . e($row->name) . '">
                            <div class="product-info-text">
                                <a href="' . route('admin.product.show', $row->id) . '" class="product-name-link" title="' . e($row->name) . '">' . e($row->name) . '</a>
                                ' . $model . '
                            </div>
                        </div>';
            })
            ->addColumn('manufacture_image', function ($row) {
                $recipe = $row->recipe;
                $imgs = $recipe && !empty($recipe->manufacture_images) ? $recipe->manufacture_images : [];
                $hasImg = !empty($imgs) && isset($imgs[0]);
                $img = $hasImg ? asset($imgs[0]) : asset('images/no-image.png');
                $allImgs = $hasImg ? array_map(function($im) { return asset($im); }, $imgs) : [$img];
                $title = $row->name;

                if (!$hasImg) {
                    return '<div class="mfg-empty-box" title="No manufacture image">
                                <i data-feather="image" style="width: 15px; height: 15px;"></i>
                                <span>No Image</span>
                            </div>';
                }

                $countBadge = count($allImgs) > 1 ? '<span class="mfg-count-badge">' . count($allImgs) . '</span>' : '';

                return '<div class="btn-preview-mfg-img"
                             data-img="' . $img . '"
                             data-all-images="' . e(json_encode($allImgs)) . '"
                             data-title="' . e($title) . '"
                             title="Click to view full blueprint">
                            <img src="' . $img . '" alt="Blueprint">
                            ' . $countBadge . '
                            <div class="mfg-zoom-badge">
                                <i data-feather="zoom-in" style="width: 10px; height: 10px;"></i>
                            </div>
                        </div>';
            })
            ->addColumn('category', function ($row) {
                $parts = [];
                if ($row->category) {
                    $parts[] = '<span class="cat-primary">' . e($row->category->name) . '</span>';
                }
                if ($row->subCategory) {
                    $parts[] = '<span class="cat-sub">' . e($row->subCategory->name) . '</span>';
                }
                if ($row->subSubCategory) {
                    $parts[] = '<span class="cat-sub">' . e($row->subSubCategory->name) . '</span>';
                }
                if (empty($parts)) {
                    return '<span class="text-muted">N/A</span>';
                }
                return '<div class="category-trail">' . implode('<span class="cat-sep">&rsaquo;</span>', $parts) . '</div>';
            })
            ->addColumn('price', function ($row) use ($calculator) {
                if ($row->is_manufacturer) {
                    try {
                        $price = $calculator->calculate($row->id)['retail_price'];
                    } catch (\Exception $e) {
                        $price = $row->selling_price;
                    }

                    return '<span class="price-text">৳' . number_format((float) $price, 2) . '</span>';
                }

                $formattedPrice = '৳' . number_format((float) ($row->selling_price ?? 0), 2);
                $editBtn = perm_html('product.edit', '<a href="javascript:void(0)" class="btn btn-sm btn-outline-primary inline-edit-btn editPriceStock" data-id="' . $row->id . '" data-type="price" data-value="' . $row->selling_price . '" title="Edit Price"><i data-feather="edit-2"></i></a>');
                return '<div class="d-inline-flex align-items-center justify-content-end" style="gap: 5px;"><span class="price-text">' . $formattedPrice . '</span>' . $editBtn . '</div>';
            })
            ->addColumn('stock', function ($row) {
                $qty = (int) $row->stock;
                $badgeClass = $qty <= 0 ? 'stock-badge-empty' : ($qty <= 10 ? 'stock-badge-low' : 'stock-badge-ok');
                $badge = '<span class="stock-pill ' . $badgeClass . '">' . number_format($qty) . '</span>';

                if ($row->is_manufacturer) {
                    return $badge;
                }

                $editBtn = perm_html('product.edit', '<a href="javascript:void(0)" class="btn btn-sm btn-outline-primary inline-edit-btn editPriceStock" data-id="' . $row->id . '" data-type="stock" data-value="' . $row->stock . '" title="Edit Stock"><i data-feather="edit-2"></i></a>');
                return '<div class="d-inline-flex align-items-center justify-content-center" style="gap: 5px;">' . $badge . $editBtn . '</div>';
            })
            ->addColumn('featured', function ($row) {
                $featured = $row->is_featured == 1 ? 'checked' : '';
                return perm_html('product.edit', '<div class="custom-control custom-switch custom-switch-success d-inline-block">
                            <input type="checkbox" class="custom-control-input changeFeatured" data-id="' . $row->id . '" id="featured_' . $row->id . '" ' . $featured . '>
                            <label class="custom-control-label" for="featured_' . $row->id . '">
                                <span class="switch-icon-left"><i data-feather="check"></i></span>
                                <span class="switch-icon-right"><i data-feather="x"></i></span>
                            </label>
                        </div>');
            })
            ->addColumn('model_no', function ($row) {
                return $row->model_no
                    ? '<span class="model-code-pill">' . e($row->model_no) . '</span>'
                    : '<span class="text-muted">&mdash;</span>';
            })
            ->addColumn('dealer_show', function ($row) {
                return $this->visibilityToggle($row->id, 'dealer_show', (bool) $row->dealer_show);
            })
            ->addColumn('customer_show', function ($row) {
                return $this->visibilityToggle($row->id, 'customer_show', (bool) $row->customer_show);
            })
            ->addColumn('manufacturer', function ($row) {
                if($row->is_manufacturer == 1){
                    return '<span class="badge badge-info">Yes</span>';
                } else {
                    return '<span class="badge badge-secondary">No</span>';
                }
            })
            ->addColumn('status', function ($row) {
                $status = $row->status == 1 ? 'checked' : '';
                return perm_html('product.edit', '<div class="custom-control custom-switch custom-switch-success d-inline-block">
                            <input type="checkbox" class="custom-control-input changeStatus" data-id="' . $row->id . '" id="status_' . $row->id . '" ' . $status . '>
                            <label class="custom-control-label" for="status_' . $row->id . '">
                                <span class="switch-icon-left"><i data-feather="check"></i></span>
                                <span class="switch-icon-right"><i data-feather="x"></i></span>
                            </label>
                        </div>');
            })
            ->addColumn('action', function ($row) {
                $items = admin_module_actions('product', [
                    'show' => '<a class="dropdown-item" href="' . route('admin.product.show', $row->id) . '"><i data-feather="eye" class="mr-50"></i><span>View</span></a>'
                        . '<a class="dropdown-item" href="' . route('admin.product.barcode', $row->id) . '"><i data-feather="grid" class="mr-50"></i><span>Barcode</span></a>'
                        . '<a class="dropdown-item" href="' . route('admin.product.sticker', $row->id) . '"><i data-feather="tag" class="mr-50"></i><span>Sticker (32x55)</span></a>',
                    'edit' => '<a class="dropdown-item" href="' . route('admin.product.edit', $row->id) . '"><i data-feather="edit-2" class="mr-50"></i><span>Edit</span></a>',
                    'create' => '<a class="dropdown-item" href="' . route('admin.product.duplicate', $row->id) . '"><i data-feather="copy" class="mr-50"></i><span>Duplicate</span></a>',
                    'delete' => '<a class="dropdown-item deleteProduct" href="javascript:void(0)" data-id="' . $row->id . '"><i data-feather="trash" class="mr-50"></i><span>Delete</span></a>',
                ]);
                if ($items === '') {
                    return '';
                }
                return '<div class="dropdown">
                    <button type="button" class="btn btn-sm dropdown-toggle hide-arrow py-0" data-toggle="dropdown">
                        <i data-feather="more-vertical"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">' . $items . '</div>
                </div>';
            })
            ->rawColumns(['product', 'manufacture_image', 'category', 'price', 'stock', 'featured', 'model_no', 'manufacturer', 'dealer_show', 'customer_show', 'status', 'action'])
            ->make(true);
    }

    public function create()
    {
        $categories = Category::where('status', 1)->get();
        $attributes = ProductAttribute::where('status', 1)->get();
        $variations = \App\Models\Variation::with('variationValues')->get();
        $units = \App\Models\Unit::where('status', 1)->get();
        $raw_material = RawMaterialProduct::with(['materialType', 'unit'])->get();
        $cost_settings = \App\Models\CostSetting::where('status', 1)->orderBy('cost_title')->get();
        return view('admin.product.create', compact('categories', 'attributes', 'variations', 'units', 'raw_material', 'cost_settings'));
    }

    public function store(Request $request, ProductRecipeWriter $writer)
    {
        $request->validate($this->productRules($request));

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $writer) {
            $product = new Product();
            $product->name = $request->name;
            $product->model_no = $request->model_no;
            $product->slug = $this->uniqueProductSlug($request->name);
            $product->category_id = $request->category_id;
            $product->sub_category_id = $request->sub_category_id;
            $product->sub_sub_category_id = $request->sub_sub_category_id;
            $product->unit_id = $request->unit_id;
            $product->short_description = $request->short_description;
            $product->max_order_qty = (int) ($request->max_order_qty ?? 0);
            $product->is_featured = $request->is_featured ? 1 : 0;
            $product->is_manufacturer = $request->is_manufacturer ? 1 : 0;
            $product->dealer_show = $request->boolean('dealer_show') ? 1 : 0;
            $product->customer_show = $request->boolean('customer_show') ? 1 : 0;
            $product->status = $request->status ?? 1;
            $product->selling_price = $request->filled('selling_price') ? $request->selling_price : null;
            $product->cost_price = $request->cost_price ?? 0;
            $product->stock = (int) ($request->stock ?? 0);
            $product->discount_type = $request->discount_type;
            $product->discount_amount = $request->discount_amount ?? 0;

            if ($request->hasFile('featured_image')) {
                $filename = $this->uploadOne($request->featured_image, 600, 600, config('imagepath.product'));
                $product->featured_image = $filename;
            }

            $product->save();

            if ($request->boolean('is_manufacturer')) {
                $writer->sync($product, $request);
            }

            // Multi images
            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $image) {
                    $filename = $this->uploadOne($image, 600, 600, config('imagepath.product'));
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image' => $filename,
                    ]);
                }
            }

            // Attributes
            if ($request->attributes_id) {
                foreach ($request->attributes_id as $key => $attr_id) {
                    if (isset($request->attribute_values[$key]) && $request->attribute_values[$key]) {
                        ProductAttributeValue::create([
                            'product_id' => $product->id,
                            'product_attribute_id' => $attr_id,
                            'attribute_value' => $request->attribute_values[$key],
                        ]);
                    }
                }
            }

            // Variations
            if ($request->variation_values) {
                foreach ($request->variation_values as $variation_id => $values) {
                    foreach ($values as $value_id) {
                        \App\Models\ProductVariation::create([
                            'product_id' => $product->id,
                            'variation_id' => $variation_id,
                            'variation_value_id' => $value_id,
                        ]);
                    }
                }
            }
        });

        return response()->json(['success' => 'Product saved successfully.']);
    }

    public function edit($id)
    {
        $product = Product::with(['gallery', 'attributes.attribute', 'variations', 'recipe.items.rawMaterialProduct.materialType', 'recipe.items.rawMaterialProduct.unit', 'recipe.costSetting.items.costHead'])->findOrFail($id);
        $categories = Category::where('status', 1)->get();
        $subcategories = SubCategory::where('category_id', $product->category_id)->get();
        $subsubcategories = $product->sub_category_id ? SubSubCategory::where('sub_category_id', $product->sub_category_id)->get() : collect();
        $attributes = ProductAttribute::where('status', 1)->get();
        $variations = \App\Models\Variation::with('variationValues')->get();
        $units = \App\Models\Unit::where('status', 1)->get();
        $raw_material = RawMaterialProduct::with(['materialType', 'unit'])->get();
        $cost_settings = \App\Models\CostSetting::orderBy('cost_title')->get();
        return view('admin.product.edit', compact('product', 'categories', 'subcategories', 'subsubcategories', 'attributes', 'variations', 'units', 'raw_material', 'cost_settings'));
    }

    public function duplicate($id)
    {
        $product = Product::with(['gallery', 'attributes.attribute', 'variations', 'recipe.items.rawMaterialProduct.materialType', 'recipe.items.rawMaterialProduct.unit', 'recipe.costSetting.items.costHead'])->findOrFail($id);
        $categories = Category::where('status', 1)->get();
        $subcategories = SubCategory::where('category_id', $product->category_id)->get();
        $subsubcategories = $product->sub_category_id ? SubSubCategory::where('sub_category_id', $product->sub_category_id)->get() : collect();
        $attributes = ProductAttribute::where('status', 1)->get();
        $variations = \App\Models\Variation::with('variationValues')->get();
        $units = \App\Models\Unit::where('status', 1)->get();
        $raw_material = RawMaterialProduct::with(['materialType', 'unit'])->get();
        $cost_settings = \App\Models\CostSetting::where('status', 1)->orderBy('cost_title')->get();

        return view('admin.product.duplicate', compact('product', 'categories', 'subcategories', 'subsubcategories', 'attributes', 'variations', 'units', 'raw_material', 'cost_settings'));
    }

    public function duplicateStore(Request $request, $id, ProductRecipeWriter $writer)
    {
        $source = Product::with(['gallery', 'recipe'])->findOrFail($id);
        $request->validate($this->productRules($request));

        $name = $this->uniqueProductName(trim($request->name));

        $product = new Product();
        $product->name = $name;
        $product->model_no = $request->model_no;
        $product->slug = $this->uniqueProductSlug($name);
        $product->category_id = $request->category_id;
        $product->sub_category_id = $request->sub_category_id;
        $product->sub_sub_category_id = $request->sub_sub_category_id;
        $product->unit_id = $request->unit_id;
        $product->short_description = $request->short_description;
        $product->max_order_qty = $request->max_order_qty ?? 0;
        $product->is_featured = $request->is_featured ? 1 : 0;
        $product->is_manufacturer = $request->is_manufacturer ? 1 : 0;
        $product->dealer_show = $request->boolean('dealer_show') ? 1 : 0;
        $product->customer_show = $request->boolean('customer_show') ? 1 : 0;
        $product->status = $request->status ?? 1;
        $product->selling_price = $request->filled('selling_price') ? $request->selling_price : null;
        $product->cost_price = $request->cost_price ?? 0;
        $product->stock = $request->stock ?? 0;
        $product->discount_type = $request->discount_type;
        $product->discount_amount = $request->discount_amount ?? 0;

        if ($request->hasFile('featured_image')) {
            $product->featured_image = $this->uploadOne($request->featured_image, 600, 600, config('imagepath.product'));
        } elseif ($source->featured_image) {
            $copied = $this->copyPublicFile(
                trim(config('imagepath.product'), '/') . '/' . ltrim($source->featured_image, '/'),
                config('imagepath.product')
            );
            $product->featured_image = $copied ? '/' . $copied : null;
        }

        $product->save();

        if ($request->boolean('is_manufacturer')) {
            $copiedImages = [];
            foreach ((array) $request->input('existing_images', []) as $path) {
                $copied = $this->copyPublicFile($path, 'uploads/product_recipes');
                if ($copied) {
                    $copiedImages[] = 'uploads/product_recipes/' . $copied;
                }
            }
            $request->merge(['existing_images' => $copiedImages]);
            $writer->sync($product, $request);
        }

        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $image) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $this->uploadOne($image, 600, 600, config('imagepath.product')),
                ]);
            }
        }

        $excludedGalleryIds = (array) $request->input('excluded_gallery_ids', []);
        foreach ($source->gallery as $image) {
            if (in_array($image->id, $excludedGalleryIds)) {
                continue;
            }
            $copied = $this->copyPublicFile(
                trim(config('imagepath.product'), '/') . '/' . ltrim($image->image, '/'),
                config('imagepath.product')
            );
            if ($copied) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => '/' . $copied,
                ]);
            }
        }

        if ($request->attributes_id) {
            foreach ($request->attributes_id as $key => $attr_id) {
                if ($request->attribute_values[$key]) {
                    ProductAttributeValue::create([
                        'product_id' => $product->id,
                        'product_attribute_id' => $attr_id,
                        'attribute_value' => $request->attribute_values[$key],
                    ]);
                }
            }
        }

        if ($request->variation_values) {
            foreach ($request->variation_values as $variation_id => $values) {
                foreach ($values as $value_id) {
                    \App\Models\ProductVariation::create([
                        'product_id' => $product->id,
                        'variation_id' => $variation_id,
                        'variation_value_id' => $value_id,
                    ]);
                }
            }
        }

        return response()->json(['success' => 'Product duplicated successfully.']);
    }

    private function uniqueProductName(string $name): string
    {
        if (! Product::where('name', $name)->exists()) {
            return $name;
        }

        $candidate = $name . ' duplicate';
        $i = 2;
        while (Product::where('name', $candidate)->exists()) {
            $candidate = $name . ' duplicate ' . $i;
            $i++;
        }

        return $candidate;
    }

    private function uniqueProductSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name) ?: 'product';
        $base = $slug;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function copyPublicFile(?string $relativePath, string $destinationDir): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $source = public_path(ltrim($relativePath, '/'));
        if (! is_file($source)) {
            return null;
        }

        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $filename = time() . '_' . uniqid() . ($extension ? '.' . $extension : '');
        $destinationDir = trim($destinationDir, '/');
        $destination = public_path($destinationDir . '/' . $filename);

        if (! is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0755, true);
        }

        copy($source, $destination);

        return $filename;
    }

    public function barcode($id)
    {
        $product = Product::findOrFail($id);
        $code = trim((string) $product->model_no) !== '' ? trim((string) $product->model_no) : (string) $product->id;

        return view('admin.product.barcode', compact('product', 'code'));
    }

    public function barcodePdf(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $code = trim((string) $product->model_no) !== '' ? trim((string) $product->model_no) : (string) $product->id;
        $row = max(1, min(12, (int) $request->query('row', 1)));
        $column = max(1, min(40, (int) $request->query('column', 1)));
        $barcode = Code128::file($code);

        $pdf = Pdf::loadView('admin.product.barcode_pdf', compact('product', 'code', 'row', 'column', 'barcode'))
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true);

        $safe = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $code), '-') ?: $product->id;

        return $pdf->download('barcode-' . $safe . '.pdf');
    }

    public function sticker($id)
    {
        $product = Product::findOrFail($id);
        $productDetailsUrl = 'https://woodmachinery.com.bd/product/' . $product->id;
        $qrSvg = $this->generateQrSvg($productDetailsUrl);
        $toolImage = $this->getProcessedToolImage($product, 'rct', false);

        return view('admin.product.sticker', compact('product', 'qrSvg', 'toolImage', 'productDetailsUrl'));
    }

    public function stickerPdf(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $brand = strtolower((string) $request->query('brand', 'rct'));
        if (!in_array($brand, ['rct', 'tiger', 'tiger_bd', 'tiger-bd'])) {
            $brand = 'rct';
        }
        if ($brand === 'tiger_bd' || $brand === 'tiger-bd') {
            $brand = 'tiger';
        }

        $row = max(1, min(10, (int) $request->query('row', 3)));
        $column = max(1, min(30, (int) $request->query('column', 8)));
        $customName = trim((string) $request->query('name', ''));
        $productName = $customName !== '' ? $customName : $product->name;

        $productDetailsUrl = 'https://woodmachinery.com.bd/product/' . $product->id;
        $qrSvg = $this->generateQrSvg($productDetailsUrl);
        $toolImage = $this->getProcessedToolImage($product, $brand, true);

        $rctLogo = public_path('images/stickers/rct_logo.jpg');
        $tigerShark = public_path('images/stickers/tiger_shark.jpg');

        // Original sticker dimensions strictly 55mm x 32mm (32x55mm)
        $cellWidth = 55.0;
        $cellHeight = 32.0;

        // Auto orientation: if row > 3 (e.g. 5 across), Landscape fits 55mm*5 = 275mm within 297mm
        $orientation = $request->query('orientation');
        if (!in_array($orientation, ['portrait', 'landscape'])) {
            $orientation = $row > 3 ? 'landscape' : 'portrait';
        }

        if ($orientation === 'landscape') {
            $pageW = 297.0;
            $pageH = 210.0;
            $maxRowsPerPage = 6;
        } else {
            $pageW = 210.0;
            $pageH = 297.0;
            $maxRowsPerPage = 9;
        }

        $totalW = $row * $cellWidth;
        $marginH = max(4.0, floor((($pageW - $totalW) / 2) * 10) / 10);
        $marginV = max(2.0, floor((($pageH - (min($maxRowsPerPage, $column) * $cellHeight)) / 2) * 10) / 10);
        if ($orientation === 'portrait' && $column >= 9) {
            $marginV = 2.0;
        }

        $scaleW = 1.0;
        $scaleH = 1.0;
        $scaleMin = 1.0;

        $toolWidth = 17.5;
        $toolMaxH = 30.8;

        $mainWidth = 34.3;
        $fitted = $this->fitStickerName($productName);
        $nameBoxH = $fitted['nameBoxH'];
        $nameRowH = $fitted['nameRowH'];
        $headerH = $fitted['headerH'];

        $logoMaxW = $brand === 'tiger' ? 18.5 : 20.5;
        $logoMaxH = min($brand === 'tiger' ? 12.0 : 14.0, max(8.0, $headerH - 3.0));

        $qrSize = 13.0;
        $fontSize = $fitted['fontSize'];
        $lineHeight = $fitted['lineHeight'];
        $brandFontSize = 7.0;

        $pdf = Pdf::loadView('admin.product.sticker_pdf', compact(
            'product', 'brand', 'row', 'column', 'productName', 'qrSvg', 'toolImage', 'rctLogo', 'tigerShark',
            'cellWidth', 'cellHeight', 'marginH', 'marginV', 'scaleW', 'scaleH', 'toolWidth', 'toolMaxH',
            'mainWidth', 'nameBoxH', 'nameRowH', 'headerH', 'logoMaxW', 'logoMaxH', 'qrSize', 'fontSize', 'lineHeight', 'brandFontSize',
            'orientation'
        ))
        ->setPaper('a4', $orientation)
        ->setOption('isRemoteEnabled', true);

        $safe = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $productName), '-') ?: $product->id;

        return $pdf->download('sticker-32x55-' . $brand . '-' . $safe . '.pdf');
    }

    /**
     * Size the sticker name so the full product name stays inside the box.
     */
    protected function fitStickerName(string $name): array
    {
        $name = trim($name);
        $innerW = 30.2;
        $maxBox = 12.2;
        $minBox = 8.0;
        $pad = 1.1;
        $font = 7.0;
        $bestBox = $minBox;
        $bestFont = $font;
        $bestLine = round($font * 1.15, 2);

        while ($font >= 4.6) {
            $lineH = $font * 1.15;
            $charW = $font * 0.352778 * 0.62;
            $perLine = max(6, (int) floor($innerW / $charW));
            $lines = $this->estimateWrappedLines(mb_strtoupper($name), $perLine);
            $box = ($lines * $lineH * 0.352778) + $pad;
            $bestBox = $box;
            $bestFont = $font;
            $bestLine = round($lineH, 2);
            if ($box <= $maxBox) {
                break;
            }
            $font = round($font - 0.2, 1);
        }

        $nameBoxH = round(min($maxBox, max($minBox, $bestBox)), 2);
        $nameRowH = round($nameBoxH + 1.6, 2);
        $headerH = round(29.6 - $nameRowH, 2);
        if ($headerH < 14.8) {
            $headerH = 14.8;
            $nameRowH = round(29.6 - $headerH, 2);
            $nameBoxH = round(max($minBox, $nameRowH - 1.6), 2);
        }

        return [
            'fontSize' => $bestFont,
            'lineHeight' => $bestLine,
            'nameBoxH' => $nameBoxH,
            'nameRowH' => $nameRowH,
            'headerH' => $headerH,
        ];
    }

    protected function estimateWrappedLines(string $name, int $perLine): int
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];
        if ($words === [] || $words === ['']) {
            return 1;
        }

        $lines = 1;
        $used = 0;
        foreach ($words as $word) {
            $len = mb_strlen($word);
            if ($len > $perLine) {
                if ($used > 0) {
                    $lines++;
                    $used = 0;
                }
                $chunks = (int) ceil($len / $perLine);
                $lines += $chunks - 1;
                $used = $len % $perLine;
                if ($used === 0) {
                    $used = $perLine;
                }
                continue;
            }

            $need = $used === 0 ? $len : $len + 1;
            if ($used + $need > $perLine) {
                $lines++;
                $used = $len;
            } else {
                $used += $need;
            }
        }

        return max(1, $lines);
    }

    protected function generateQrSvg(string $url): string
    {
        $options = new \chillerlan\QRCode\QROptions([
            'eccLevel'         => \chillerlan\QRCode\Common\EccLevel::M,
            'addQuietzone'     => true,
            'quietzoneSize'    => 1,
            'drawLightModules' => false,
        ]);
        $raw = (new \chillerlan\QRCode\QRCode($options))->render($url);
        $svg = base64_decode(substr($raw, strpos($raw, ',') + 1));

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    protected function getProcessedToolImage(Product $product, string $brand = 'rct', bool $forPdf = false): string
    {
        // Strictly use the product's original Featured Image (unchanged, same as Product List)
        $src = null;
        $publicRelPath = null;

        if (!empty($product->featured_image)) {
            $relCandidates = [
                trim(config('imagepath.product'), '/') . '/' . ltrim($product->featured_image, '/'),
                ltrim(config('imagepath.product') . $product->featured_image, '/'),
                ltrim($product->featured_image, '/'),
            ];
            foreach ($relCandidates as $rel) {
                $full = public_path($rel);
                if (file_exists($full) && !is_dir($full)) {
                    $src = $full;
                    $publicRelPath = $rel;
                    break;
                }
            }
        }

        // Safe Fallback: If Featured Image file is missing on disk, fallback to Gallery image
        if (!$src) {
            $gallery = $product->relationLoaded('gallery') ? $product->gallery : $product->gallery()->get();
            if ($gallery) {
                foreach ($gallery as $galleryItem) {
                    if ($galleryItem->image) {
                        $relCandidates = [
                            trim(config('imagepath.product'), '/') . '/' . ltrim($galleryItem->image, '/'),
                            ltrim($galleryItem->image, '/'),
                        ];
                        foreach ($relCandidates as $rel) {
                            $full = public_path($rel);
                            if (file_exists($full) && !is_dir($full)) {
                                $src = $full;
                                $publicRelPath = $rel;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        if ($src) {
            $cacheKey = 'sticker_tool_png_' . md5($src . filemtime($src) . '_v5_aibg');

            try {
                $pngBase64 = \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addDays(30), function () use ($src) {
                    $im = $this->extractCleanProductImage($src);
                    $im->setImageFormat('png');
                    $blob = $im->getImageBlob();
                    $im->clear();
                    $im->destroy();
                    return base64_encode($blob);
                });

                if ($forPdf) {
                    $bgColor = $brand === 'tiger' ? '#dcd98f' : '#f7c120';
                    $im = new \Imagick();
                    $im->readImageBlob(base64_decode($pngBase64));
                    $im->setImageBackgroundColor(new \ImagickPixel($bgColor));
                    $flattened = $im->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
                    $flattened->setImageFormat('jpeg');
                    $flattened->setImageCompressionQuality(95);
                    $jpgBlob = $flattened->getImageBlob();
                    $flattened->clear();
                    $flattened->destroy();
                    $im->clear();
                    $im->destroy();

                    return 'data:image/jpeg;base64,' . base64_encode($jpgBlob);
                }

                return 'data:image/png;base64,' . $pngBase64;
            } catch (\Throwable $e) {
                if ($forPdf) {
                    $bgColor = $brand === 'tiger' ? '#dcd98f' : '#f7c120';
                    return $this->ensureJpgFallback($bgColor);
                }
                return asset($publicRelPath);
            }
        }

        if ($forPdf) {
            $bgColor = $brand === 'tiger' ? '#dcd98f' : '#f7c120';
            return $this->ensureJpgFallback($bgColor);
        }
        return asset('images/no-image.png');
    }

    /**
     * DomPDF embeds JPEG natively without the PHP GD extension (PNG requires GD).
     */
    protected function ensureJpgFallback(string $bgColor): string
    {
        try {
            $im = new \Imagick(public_path('images/no-image.png'));
            $im->setImageBackgroundColor(new \ImagickPixel($bgColor));
            $flattened = $im->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
            $flattened->setImageFormat('jpeg');
            $flattened->setImageCompressionQuality(90);
            $jpgBlob = $flattened->getImageBlob();
            $flattened->clear();
            $flattened->destroy();
            $im->clear();
            $im->destroy();

            return 'data:image/jpeg;base64,' . base64_encode($jpgBlob);
        } catch (\Throwable $e) {
            return public_path('images/stickers/rct_logo.jpg');
        }
    }

    /**
     * Remove exterior white background via existing Imagick flood-fill.
     * If an opaque background still remains (colored, gradient, photo, etc.),
     * run local AI background removal (@imgly/background-removal-node) to produce
     * a clean transparent PNG, then tightly trim empty margins.
     */
    protected function extractCleanProductImage(string $src): \Imagick
    {
        $im = new \Imagick($src);
        $im->setImageAlphaChannel(\Imagick::ALPHACHANNEL_ACTIVATE);

        $cornerPixel = $im->getImagePixelColor(0, 0);
        $rgba = $cornerPixel->getColor(true);

        // Keep existing fast-path for pure white backgrounds;
        // if already transparent, skip flood-fill so we never touch product pixels.
        if ($rgba['a'] >= 0.9 && $rgba['r'] > 0.85 && $rgba['g'] > 0.85 && $rgba['b'] > 0.85) {
            $im->borderImage($cornerPixel, 1, 1);
            $fuzz = 0.07 * \Imagick::getQuantum();
            $im->floodFillPaintImage(new \ImagickPixel('none'), $fuzz, $cornerPixel, 0, 0, false);
            $im->shaveImage(1, 1);
        }

        // Only invoke AI background removal if an opaque background still exists
        if ($this->hasOpaqueBackground($im)) {
            $aiIm = $this->removeBackgroundWithAi($src);
            if ($aiIm !== null) {
                $im->clear();
                $im->destroy();
                $im = $aiIm;
            }
        }

        // Trim transparent outer margins tightly (5% fuzz strips faint ghost edge pixels)
        $im->trimImage(0.05 * \Imagick::getQuantum());
        $im->setImagePage(0, 0, 0, 0);

        return $im;
    }

    /**
     * Detect whether the image still has an opaque background by sampling
     * perimeter points and slightly inset corner points.
     */
    protected function hasOpaqueBackground(\Imagick $im): bool
    {
        $w = $im->getImageWidth();
        $h = $im->getImageHeight();
        if ($w < 10 || $h < 10) {
            return false;
        }

        $samples = [];
        $fractions = [0.1, 0.3, 0.5, 0.7, 0.9];
        foreach ($fractions as $f) {
            $x = max(0, min($w - 1, (int) round(($w - 1) * $f)));
            $y = max(0, min($h - 1, (int) round(($h - 1) * $f)));
            $samples[] = [$x, 1];
            $samples[] = [$x, max(0, $h - 2)];
            $samples[] = [1, $y];
            $samples[] = [max(0, $w - 2), $y];
        }

        // Inset corners (catches rounded-corner colored/gradient backgrounds)
        $dx = max(2, (int) round($w * 0.06));
        $dy = max(2, (int) round($h * 0.06));
        $samples[] = [$dx, $dy];
        $samples[] = [$w - 1 - $dx, $dy];
        $samples[] = [$dx, $h - 1 - $dy];
        $samples[] = [$w - 1 - $dx, $h - 1 - $dy];

        $opaqueCount = 0;
        foreach ($samples as [$sx, $sy]) {
            $c = $im->getImagePixelColor($sx, $sy)->getColor(true);
            if (($c['a'] ?? 1.0) >= 0.5) {
                $opaqueCount++;
            }
        }

        return ($opaqueCount / count($samples)) >= 0.4;
    }

    /**
     * Run local AI background removal via Node (@imgly/background-removal-node).
     * Returns a transparent Imagick instance on success, or null on failure.
     */
    protected function removeBackgroundWithAi(string $src): ?\Imagick
    {
        $script = base_path('scripts/remove-bg.mjs');
        if (!file_exists($script)) {
            return null;
        }

        $nodeBin = trim((string) shell_exec('which node 2>/dev/null')) ?: '/usr/bin/node';
        if (!is_executable($nodeBin)) {
            return null;
        }

        $tmpDir = sys_get_temp_dir();

        $uid = uniqid('sticker_bg_', true);
        $tmpIn = $tmpDir . '/' . $uid . '_in.png';
        $tmpOut = $tmpDir . '/' . $uid . '_out.png';

        try {
            // Normalize input to PNG so webp/jpg/avif/etc. are always decoded cleanly
            $srcIm = new \Imagick($src);
            $srcIm->setImageFormat('png');
            $srcIm->writeImage($tmpIn);
            $srcIm->clear();
            $srcIm->destroy();

            $process = new \Symfony\Component\Process\Process([$nodeBin, $script, $tmpIn, $tmpOut], base_path());
            $process->setTimeout(60);
            $process->run();

            if ($process->isSuccessful() && file_exists($tmpOut) && filesize($tmpOut) > 0) {
                $outIm = new \Imagick($tmpOut);
                $outIm->setImageAlphaChannel(\Imagick::ALPHACHANNEL_ACTIVATE);
                return $outIm;
            }
        } catch (\Throwable $e) {
            // Fall back safely to existing Imagick result
        } finally {
            @unlink($tmpIn);
            @unlink($tmpOut);
        }

        return null;
    }

    public function show($id, ProductPriceCalculator $calculator)
    {
        $product = Product::with([
            'category',
            'subCategory',
            'subSubCategory',
            'unit',
            'gallery',
            'attributes.attribute',
            'variations.variation',
            'variations.variationValue',
            'recipe.items.rawMaterialProduct.materialType',
            'recipe.items.rawMaterialProduct.unit',
            'recipe.costSetting.items.costHead',
        ])->findOrFail($id);

        $pricing = $this->productPricing($product, $calculator);

        return view('admin.product.show', compact('product', 'pricing'));
    }

    public function update(Request $request, $id, ProductRecipeWriter $writer)
    {
        $request->validate($this->productRules($request));

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id, $writer) {
            $product = Product::findOrFail($id);
            $product->name = $request->name;
            $product->model_no = $request->model_no;
            $product->slug = $this->uniqueProductSlug($request->name, (int) $id);
            $product->category_id = $request->category_id;
            $product->sub_category_id = $request->sub_category_id;
            $product->sub_sub_category_id = $request->sub_sub_category_id;
            $product->unit_id = $request->unit_id;
            $product->short_description = $request->short_description;
            $product->max_order_qty = (int) ($request->max_order_qty ?? 0);
            $product->is_featured = $request->is_featured ? 1 : 0;
            $product->is_manufacturer = $request->is_manufacturer ? 1 : 0;
            $product->dealer_show = $request->boolean('dealer_show') ? 1 : 0;
            $product->customer_show = $request->boolean('customer_show') ? 1 : 0;
            $product->status = $request->status ?? 1;
            $product->selling_price = $request->filled('selling_price') ? $request->selling_price : null;
            $product->cost_price = $request->cost_price ?? 0;
            $product->stock = (int) ($request->stock ?? 0);
            $product->discount_type = $request->discount_type;
            $product->discount_amount = $request->discount_amount ?? 0;

            if ($request->hasFile('featured_image')) {
                if ($product->featured_image) {
                    $this->deleteOne(config('imagepath.product'), $product->featured_image);
                }
                $filename = $this->uploadOne($request->featured_image, 600, 600, config('imagepath.product'));
                $product->featured_image = $filename;
            }

            $product->save();

            if ($request->boolean('is_manufacturer')) {
                $writer->sync($product, $request);
            }

            // Delete removed gallery images
            if ($request->filled('deleted_gallery_ids')) {
                $deletedIds = (array) $request->deleted_gallery_ids;
                $delImages = ProductImage::where('product_id', $product->id)->whereIn('id', $deletedIds)->get();
                foreach ($delImages as $delImg) {
                    if ($delImg->image) {
                        $this->deleteOne(config('imagepath.product'), $delImg->image);
                    }
                    $delImg->delete();
                }
            }

            // Multi images
            if ($request->hasFile('gallery')) {
                foreach ($request->file('gallery') as $image) {
                    $filename = $this->uploadOne($image, 600, 600, config('imagepath.product'));
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image' => $filename,
                    ]);
                }
            }

            // Update Attributes
            ProductAttributeValue::where('product_id', $product->id)->delete();
            if ($request->attributes_id) {
                foreach ($request->attributes_id as $key => $attr_id) {
                    if (isset($request->attribute_values[$key]) && $request->attribute_values[$key]) {
                        ProductAttributeValue::create([
                            'product_id' => $product->id,
                            'product_attribute_id' => $attr_id,
                            'attribute_value' => $request->attribute_values[$key],
                        ]);
                    }
                }
            }

            // Update Variations
            \App\Models\ProductVariation::where('product_id', $product->id)->delete();
            if ($request->variation_values) {
                foreach ($request->variation_values as $variation_id => $values) {
                    foreach ($values as $value_id) {
                        \App\Models\ProductVariation::create([
                            'product_id' => $product->id,
                            'variation_id' => $variation_id,
                            'variation_value_id' => $value_id,
                        ]);
                    }
                }
            }
        });

        return response()->json(['success' => 'Product updated successfully.']);
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        return $this->softDeleteRecord($id, $softDeleteService);
    }

    public function getStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:products,id',
            'status' => 'required|in:0,1',
        ]);
        $product = Product::findOrFail($request->id);
        $product->status = (int) $request->status;
        $product->save();
        return response()->json(['success' => 'Status changed successfully.']);
    }

    public function getFeaturedStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:products,id',
            'status' => 'required|in:0,1',
        ]);
        $product = Product::findOrFail($request->id);
        $product->is_featured = (int) $request->status;
        $product->save();
        return response()->json(['success' => 'Featured status changed successfully.']);
    }

    public function updateVisibility(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:products,id',
            'field' => 'required|in:dealer_show,customer_show',
            'value' => 'required|in:0,1',
        ]);

        $product = Product::findOrFail($request->id);
        $product->{$request->field} = (int) $request->value;
        $product->save();

        $label = $request->field === 'dealer_show' ? 'Dealer show' : 'Customer show';

        return response()->json(['success' => $label . ' updated successfully.']);
    }

    private function visibilityToggle($id, string $field, bool $on): string
    {
        $class = $on ? 'badge-success' : 'badge-danger';
        $label = $on ? 'Active' : 'Disable';

        return perm_html('product.edit', '<button type="button" class="badge ' . $class . ' border-0 toggleVisibility" data-id="' . $id . '" data-field="' . $field . '" data-value="' . ($on ? 1 : 0) . '" style="cursor:pointer;">' . $label . '</button>');
    }

    public function getManufacturerStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:products,id',
            'status' => 'required|in:0,1',
        ]);
        $product = Product::findOrFail($request->id);
        $product->is_manufacturer = (int) $request->status;
        $product->save();
        return response()->json(['success' => 'Manufacturer status changed successfully.']);
    }

    public function getSubCategory($category_id)
    {
        $subcategories = SubCategory::where('category_id', $category_id)->where('status', 1)->get();
        return response()->json($subcategories);
    }

    public function getSubSubCategory($sub_category_id)
    {
        $subsubcategories = SubSubCategory::where('sub_category_id', $sub_category_id)->where('status', 1)->get();
        return response()->json($subsubcategories);
    }

    public function updatePriceStock(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:products,id',
            'type' => 'required|in:stock,price',
            'value' => $request->input('type') === 'stock'
                ? 'required|integer|min:0'
                : 'required|numeric|min:0',
        ]);

        $product = Product::findOrFail($request->id);
        if ($product->is_manufacturer) {
            return response()->json(['error' => 'Manufacture product price and quantity cannot be updated from the product list.'], 422);
        }
        if ($request->type === 'stock') {
            $newStock = (int) $request->value;
            $oldStock = (int) ($product->stock ?? 0);
            $diff = $newStock - $oldStock;
            if ($diff !== 0) {
                $stockService = app(\App\Services\StockService::class);
                $userId = auth('admin')->id() ?? auth()->id();
                if ($diff > 0) {
                    $stockService->recordIn($product->id, $diff, 'stock_adjustment', $product->id, 'INLINE-ADJ', 'Inline stock update from Product List', $userId);
                } else {
                    $stockService->recordOut($product->id, abs($diff), 'stock_adjustment', $product->id, 'INLINE-ADJ', 'Inline stock update from Product List', $userId, false);
                }
            }
        } else {
            $product->selling_price = $request->value;
            $product->save();
        }
        return response()->json(['success' => 'Product updated successfully.']);
    }

    private function productPricing(Product $product, ProductPriceCalculator $calculator): array
    {
        if ($product->is_manufacturer) {
            if (!$product->recipe) {
                return ['type' => 'manufacture', 'available' => false];
            }

            $quote = $calculator->quote($product->id);

            return [
                'type' => 'manufacture',
                'available' => true,
                'cost_price' => $quote['total_cost_price'],
                'material_cost' => $quote['material_cost'] ?? 0,
                'charges_total' => $quote['charges_total'] ?? 0,
                'items' => $quote['items'] ?? [],
                'regular_dealer_percent' => $quote['regular_dealer_percent'],
                'regular_dealer_type' => $quote['regular_dealer_type'] ?? 'percentage',
                'regular_dealer_profit_amount' => $quote['regular_dealer_profit_amount'] ?? $quote['profit_amount'],
                'regular_dealer_price' => $quote['regular_dealer_price'],
                'special_dealer_percent' => $quote['special_dealer_percent'],
                'special_dealer_type' => $quote['special_dealer_type'] ?? 'percentage',
                'special_dealer_profit_amount' => $quote['special_dealer_profit_amount'] ?? 0,
                'special_dealer_price' => $quote['special_dealer_price'],
                'customer_profit_percent' => $quote['customer_profit_percent'] ?? 0,
                'customer_profit_type' => $quote['customer_profit_type'] ?? 'percentage',
                'customer_profit_amount' => $quote['customer_profit_amount'] ?? 0,
                'regular_price' => $quote['regular_price'],
                'discount_price' => $this->discountedPrice($quote['regular_price'], $product),
            ];
        }

        $wholesale = $product->selling_price;

        return [
            'type' => 'regular',
            'cost_price' => $product->cost_price,
            'wholesale_price' => $wholesale,
            'discount_price' => $this->discountedPrice($wholesale, $product),
        ];
    }

    private function discountedPrice($base, Product $product): ?float
    {
        if (!$product->discount_type || $product->discount_amount === null || (float) $product->discount_amount <= 0 || $base === null) {
            return null;
        }

        $base = (float) $base;
        if ($product->discount_type === 'percent') {
            return round(max(0, $base - ($base * ((float) $product->discount_amount / 100))), 2);
        }

        if ($product->discount_type === 'amount') {
            return round(max(0, $base - (float) $product->discount_amount), 2);
        }

        return null;
    }

    private function productRules(Request $request): array
    {
        $isManufacturer = $request->boolean('is_manufacturer');

        if ($isManufacturer) {
            $dealer = (float) $request->input('dealer_profit_percent', 0);
            $special = (float) $request->input('special_dealer_profit_percent', 0);
            $customer = (float) $request->input('normal_customer_profit_percent', 0);
            $maxDealer = max($dealer, $special);
            if ($maxDealer > 0 && $customer <= $maxDealer) {
                $adjusted = (fmod($maxDealer, 1) == 0) ? ($maxDealer + 1) : ceil($maxDealer);
                if ($adjusted <= $maxDealer) {
                    $adjusted = $maxDealer + 1;
                }
                $request->merge(['normal_customer_profit_percent' => $adjusted]);
            }
        }

        return [
            'name' => 'required|max:255',
            'model_no' => 'nullable|string|max:100',
            'category_id' => 'required|integer|exists:categories,id,deleted_at,NULL',
            'sub_category_id' => 'nullable|integer|exists:sub_categories,id,deleted_at,NULL',
            'sub_sub_category_id' => 'nullable|integer|exists:sub_sub_categories,id,deleted_at,NULL',
            'unit_id' => 'nullable|integer|exists:units,id,deleted_at,NULL',
            'stock' => 'nullable|integer|min:0',
            'max_order_qty' => 'nullable|integer|min:0',
            'discount_type' => 'nullable|in:percent,amount',
            'discount_amount' => 'nullable|numeric|min:0',
            'selling_price' => [$isManufacturer ? 'nullable' : 'required', 'numeric', 'min:0'],
            'cost_price' => 'required|numeric|min:0',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'raw_material_id' => 'nullable|array',
            'raw_material_id.*' => 'exists:raw_material_products,id',
            'cost_setting_id' => 'nullable|exists:cost_settings,id',
            'body_charge' => 'nullable|numeric|min:0',
            'finishing_charge' => 'nullable|numeric|min:0',
            'bearing' => 'nullable|numeric|min:0',
            'stone' => 'nullable|numeric|min:0',
            'electric_bill' => 'nullable|numeric|min:0',
            'gas_bill' => 'nullable|numeric|min:0',
            'box_price' => 'nullable|numeric|min:0',
            'carrying_charge' => 'nullable|numeric|min:0',
            'wire_price' => 'nullable|numeric|min:0',
            'pitol_price' => 'nullable|numeric|min:0',
            'global_profit_type' => 'nullable|in:percentage,fixed',
            'dealer_profit_percent' => 'nullable|numeric|min:0',
            'dealer_profit_type' => 'nullable|in:percentage,fixed',
            'special_dealer_profit_percent' => 'nullable|numeric|min:0',
            'special_dealer_profit_type' => 'nullable|in:percentage,fixed',
            'normal_customer_profit_percent' => 'nullable|numeric|min:0',
            'normal_customer_profit_type' => 'nullable|in:percentage,fixed',
            'manufacture_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:4096',
        ];
    }
}
