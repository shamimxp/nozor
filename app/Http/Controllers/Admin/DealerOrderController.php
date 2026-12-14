<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Admin\Concerns\HandlesTrash;
use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Dealer;
use App\Models\DealerOrder;
use App\Models\DealerOrderItem;
use App\Models\DealerOrderPayment;
use App\Models\Product;
use App\Services\Deletion\SoftDeleteService;
use App\Services\OrderActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;

class DealerOrderController extends Controller
{
    use HandlesTrash, AuthorizesAdminModule;

    protected function trashModuleKey(): string
    {
        return 'dealer_order';
    }

    public function __construct()
    {
        $this->authorizeAdminModule('dealer_order', [
            'dealer_order.list' => ['dueList', 'exportExcel', 'exportListPdf', 'indexByStatus'],
            'dealer_order.show' => ['exportPdf'],
            'dealer_order.edit' => ['updateStatus', 'updateItem'],
        ]);
    }

    public function indexByStatus(Request $request, string $status)
    {
        return $this->index($request, $status);
    }

    public function index(Request $request, ?string $fixedStatus = null)
    {
        if ($request->ajax()) {
            $query = DealerOrder::with('dealer')->latest();

            if ($request->order_number) {
                $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
            }
            if ($request->filled('dealer_search')) {
                $kw = trim($request->dealer_search);
                $query->whereHas('dealer', function ($q) use ($kw) {
                    $q->where('name', 'LIKE', "%{$kw}%")
                      ->orWhere('shop_name', 'LIKE', "%{$kw}%")
                      ->orWhere('phone', 'LIKE', "%{$kw}%");
                });
            }
            if ($request->start_date && $request->end_date) {
                $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
            }
            $effectiveStatus = $fixedStatus ?: $request->status;
            if ($effectiveStatus) {
                $query->where('status', $effectiveStatus);
            }

            $orders = $query->get();
            return DataTables::of($orders)
                ->addIndexColumn()
                ->addColumn('order_info', function($r) {
                    return '<strong>Order Num:</strong> ' . $r->order_number . '<br>' .
                             '<strong>Order Status:</strong> ' . ucfirst($r->status) . '<br>' .
                           '<strong>Date:</strong> ' . $r->order_date->format('d M, Y');
                })
                ->addColumn('dealer_name', function($r) {
                    $dealer = $r->dealer;
                    $shop = e($dealer?->shop_name ?? 'N/A');
                    $name = e($dealer?->name ?? 'N/A');
                    $phone = e($dealer?->phone ?? 'N/A');

                    $initials = strtoupper(mb_substr(trim($dealer?->name ?? $dealer?->shop_name ?? 'D'), 0, 2));
                    if ($dealer && !empty($dealer->profile_image) && file_exists(public_path($dealer->profile_image))) {
                        $imgUrl = asset($dealer->profile_image);
                        $avatarHtml = '<img src="' . $imgUrl . '" alt="' . $name . '" ' .
                            'class="img-preview-trigger" data-preview-url="' . $imgUrl . '" data-preview-title="' . $name . '" ' .
                            'title="Click to zoom" ' .
                            'style="width:44px;height:44px;min-width:44px;border-radius:50%;object-fit:cover;border:2px solid #e2e8f0;cursor:pointer;flex-shrink:0;">';
                    } else {
                        $avatarHtml = '<div style="width:44px;height:44px;min-width:44px;border-radius:50%;background:#eef2f7;border:1px solid #cbd5e1;color:#111c38;font-weight:700;font-size:13px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">' . e($initials) . '</div>';
                    }

                    return '<div class="d-flex align-items-center" style="gap: 10px;">' .
                                $avatarHtml .
                                '<div style="min-width: 0; line-height: 1.4; font-size: 13.5px; color: #1e293b; font-weight: 600;">' .
                                    '<div>' . $shop . '</div>' .
                                    '<div>Name: ' . $name . '</div>' .
                                    '<div>Phone: ' . $phone . '</div>' .
                                '</div>' .
                            '</div>';
                })
                ->addColumn('totals', function($r) {
                    return 'Total: ৳' . number_format($r->grand_total, 2) . '<br>' .
                            '<span class="text-success font-weight-bold">Paid: ৳' . number_format($r->paid, 2) . '</span><br>' .
                           '<small class="' . ($r->due > 0 ? 'text-danger font-weight-bold' : 'text-success') . '">Due: ৳' . number_format($r->due, 2) . '</small>';
                })
                ->addColumn('status_badge', function ($r) {
                    $statuses = [
                        'pending'        => 'Pending',
                        'confirm'        => 'Confirm',
                        'intransit'      => 'Intransit',
                        'delivered'      => 'Delivered',
                        'cancelled'      => 'Cancelled',
                    ];

                    $disabled = ($r->status == 'delivered') ? 'disabled' : '';

                    $options = '';
                    foreach ($statuses as $val => $label) {
                        $sel = ($r->status == $val) ? 'selected' : '';
                        $options .= '<option value="' . $val . '" ' . $sel . '>' . $label . '</option>';
                    }

                    return '<select class="form-control form-control-sm updateStatusSelect" data-order-id="' . $r->id . '" style="min-width:130px" ' . $disabled . '>' . $options . '</select>';
                })
                ->addColumn('action', function ($r) {
                    $btn = '<div class="d-inline-flex align-items-center" style="gap: 4px;">';
                    $btn .= perm_html('dealer_order.show', '<a href="' . route('admin.dealer-order.show', $r->id) . '" class="btn btn-info btn-sm" title="View"><i data-feather="eye"></i></a>');
                    $btn .= perm_html('dealer_order.show', '<button type="button" class="btn btn-outline-primary btn-sm view-order-history" data-order-id="' . $r->id . '" data-order-type="dealer_order" data-order-number="' . $r->order_number . '" title="View History"><i data-feather="clock"></i></button>');
                    if (in_array($r->status, ['pending', 'confirm', 'intransit'])) {
                        $btn .= perm_html('dealer_order.edit', '<a href="' . route('admin.dealer-order.edit', $r->id) . '" class="btn btn-primary btn-sm" title="Edit"><i data-feather="edit"></i></a>');
                    }
                    $btn .= perm_html('dealer_order.show', '<a href="' . route('admin.dealer-order.export-pdf', $r->id) . '" class="btn btn-secondary btn-sm" title="Download PDF"><i data-feather="download"></i></a>');
                    $btn .= perm_html('dealer_order.delete', '<a href="javascript:void(0)" data-id="' . $r->id . '" class="btn btn-danger btn-sm deleteOrder" title="Delete"><i data-feather="trash"></i></a>');
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['order_info', 'dealer_name', 'totals', 'status_badge', 'action'])
                ->make(true);
        }

        $statusTitles = [
            'pending'   => 'Pending Dealer Orders',
            'confirm'   => 'Confirm Dealer Orders',
            'intransit' => 'Intransit Dealer Orders',
            'delivered' => 'Delivered Dealer Orders',
            'cancelled' => 'Cancelled Dealer Orders',
        ];
        $pageTitle = $fixedStatus ? ($statusTitles[$fixedStatus] ?? 'Dealer Orders') : 'Dealer Orders';

        return view('admin.dealer-order.index', compact('fixedStatus', 'pageTitle'));
    }

    public function dueList(Request $request)
    {
        if ($request->ajax()) {
            $query = DealerOrder::with('dealer')->where('due', '>', 0)->whereNotIn('status', ['pending', 'cancelled'])->latest();

            if ($request->order_number) {
                $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
            }
            if ($request->filled('dealer_search')) {
                $kw = trim($request->dealer_search);
                $query->whereHas('dealer', function ($q) use ($kw) {
                    $q->where('name', 'LIKE', "%{$kw}%")
                      ->orWhere('shop_name', 'LIKE', "%{$kw}%")
                      ->orWhere('phone', 'LIKE', "%{$kw}%");
                });
            }
            if ($request->shop_name) {
                $query->whereHas('dealer', function ($q) use ($request) {
                    $q->where('shop_name', 'LIKE', '%' . $request->shop_name . '%');
                });
            }
            if ($request->dealer_phone) {
                $query->whereHas('dealer', function ($q) use ($request) {
                    $q->where('phone', 'LIKE', '%' . $request->dealer_phone . '%');
                });
            }
            if ($request->start_date && $request->end_date) {
                $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
            }
            if ($request->status) {
                $query->where('status', $request->status);
            }

            $orders = $query->get();
            return DataTables::of($orders)
                ->addIndexColumn()
                ->addColumn('order_info', function($r) {
                    return '<strong>Num:</strong> ' . $r->order_number . '<br>' .
                           '<strong>Date:</strong> ' . $r->order_date->format('d M, Y');
                })
                ->addColumn('dealer_name', function($r) {
                    $dealer = $r->dealer;
                    $shop = e($dealer?->shop_name ?? 'N/A');
                    $name = e($dealer?->name ?? 'N/A');
                    $phone = e($dealer?->phone ?? 'N/A');
                    $avatar = $dealer ? $dealer->avatarHtml(44) : '';

                    return '<div class="d-flex align-items-center" style="gap: 10px;">' .
                                $avatar .
                                '<div style="min-width: 0; line-height: 1.4; font-size: 13.5px; color: #1e293b; font-weight: 600;">' .
                                    '<div>' . $shop . '</div>' .
                                    '<div>Name: ' . $name . '</div>' .
                                    '<div>Phone: ' . $phone . '</div>' .
                                '</div>' .
                            '</div>';
                })
                ->addColumn('totals', function($r) {
                    return 'Total: ৳' . number_format($r->grand_total, 2) . '<br>' .
                            '<span class="text-success font-weight-bold">Paid: ৳' . number_format($r->paid, 2) . '</span><br>' .
                           '<small class="text-danger font-weight-bold">Due: ৳' . number_format($r->due, 2) . '</small>';
                })
                ->addColumn('status_badge', function ($r) {
                    return ucfirst($r->status);
                })
                ->addColumn('action', function ($r) {
                    $btn = '<div class="d-inline-flex align-items-center" style="gap: 4px;">';
                    $btn .= perm_html('dealer_order.show', '<a href="' . route('admin.dealer-order.show', $r->id) . '" class="btn btn-info btn-sm" title="View"><i data-feather="eye"></i></a>');
                    $btn .= perm_html('dealer_order.show', '<button type="button" class="btn btn-outline-primary btn-sm view-order-history" data-order-id="' . $r->id . '" data-order-type="dealer_order" data-order-number="' . $r->order_number . '" title="View History"><i data-feather="clock"></i></button>');
                    $btn .= perm_html('dealer_order.show', '<a href="' . route('admin.dealer-order.export-pdf', $r->id) . '" class="btn btn-secondary btn-sm" title="Download PDF"><i data-feather="download"></i></a>');
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['order_info', 'dealer_name', 'totals', 'status_badge', 'action'])
                ->make(true);
        }
        return view('admin.dealer-order.due_list');
    }

    public function create()
    {
        $orderNumber = DealerOrder::generateOrderNumber();
        $dealers     = Dealer::orderBy('shop_name')->get();
        $categories  = \App\Models\Category::orderBy('name')->get();

        $calculator  = app(\App\Services\ProductPriceCalculator::class);
        $rawProducts = Product::with(['recipe.items.rawMaterialProduct', 'recipe.costSetting.items', 'category'])
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $products = [];
        foreach ($rawProducts as $p) {
            $regularPrice = 0;
            $specialPrice = 0;

            if ($p->is_manufacturer && $p->recipe) {
                try {
                    $quote = $calculator->quote($p->id);
                    $regularPrice = (float) ($quote['regular_dealer_price'] ?? 0);
                    $specialPrice = (float) ($quote['special_dealer_price'] ?? 0);
                } catch (\Exception $e) {
                    $regularPrice = 0;
                    $specialPrice = 0;
                }
            } else {
                $basePrice = (float) ($p->selling_price ?? 0);
                $regularPrice = $basePrice;
                $specialPrice = $basePrice;
            }

            // Exclude products where price is 0 or less
            if ($regularPrice <= 0 && $specialPrice <= 0) {
                continue;
            }

            $pImg = $p->featured_image ? asset(config('imagepath.product') . $p->featured_image) : null;
            $mfgImg = null;
            if ($p->is_manufacturer && $p->recipe) {
                $mImgs = $p->recipe->manufacture_images;
                if (is_string($mImgs)) {
                    $mImgs = json_decode($mImgs, true);
                }
                if (is_array($mImgs) && count($mImgs) > 0 && !empty($mImgs[0])) {
                    $mfgImg = asset($mImgs[0]);
                }
            }

            $products[] = [
                'id'                   => $p->id,
                'name'                 => $p->name,
                'model_no'             => $p->model_no,
                'category_id'          => $p->category_id,
                'category_name'        => $p->category ? $p->category->name : 'General',
                'is_manufacturer'      => $p->is_manufacturer ? 1 : 0,
                'featured_image'       => $pImg,
                'manufacture_image'    => $mfgImg,
                'regular_dealer_price' => $regularPrice,
                'special_dealer_price' => $specialPrice,
                'stock'                => $p->is_manufacturer ? 'Made to Order' : ($p->stock ?? 0),
                'stock_qty'            => (int) ($p->stock ?? 0),
            ];
        }

        $promotionalOffers = app(\App\Services\PromotionalDiscountService::class)->activeOffersForFrontend();

        return view('admin.dealer-order.create', compact('orderNumber', 'dealers', 'categories', 'products', 'promotionalOffers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'order_date'      => 'required|date',
            'dealer_id'       => 'required|exists:dealers,id',
            'status'          => 'nullable|in:pending,confirm,intransit,delivered,cancelled',
            'carrying_charge' => 'nullable|numeric|min:0',
            'discount'        => 'nullable|numeric|min:0',
            'paid'            => 'nullable|numeric|min:0',
            'items'           => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty'     => 'required|integer|min:1',
            'items.*.price'   => 'required|numeric|min:0',
        ]);

        $stockService = app(\App\Services\StockService::class);
        $stockErrors = $stockService->validateAvailability($request->items);
        if (!empty($stockErrors)) {
            toastr()->error(implode(' ', $stockErrors));
            return back()->withInput();
        }

        try {
            DB::beginTransaction();
            $orderNumber = DealerOrder::generateOrderNumber();

            $subTotal = 0;
            $cartItems = [];

            foreach ($request->items as $item) {
                $qty = (int) $item['qty'];
                $price = (float) $item['price'];
                $lineTotal = $price * $qty;
                $subTotal += $lineTotal;

                $cartItems[] = [
                    'product_id' => $item['product_id'],
                    'qty'        => $qty,
                    'price'      => $price,
                    'total'      => $lineTotal,
                ];
            }

            $carryingCharge = (float) ($request->carrying_charge ?? 0);
            $discount       = (float) ($request->discount ?? 0);
            $promoCalc = app(\App\Services\PromotionalDiscountService::class)->calculateForItems(
                $cartItems,
                \Carbon\Carbon::parse($request->order_date)
            );
            $promotionalDiscount = (float) $promoCalc['total'];
            foreach ($cartItems as $i => $row) {
                $cartItems[$i]['promotional_discount'] = (float) ($promoCalc['lines'][$i]['discount'] ?? 0);
            }
            $grandTotal     = max(0, ($subTotal - $discount - $promotionalDiscount) + $carryingCharge);
            $paid           = (float) ($request->paid ?? 0);
            $due            = max(0, $grandTotal - $paid);

            $order = DealerOrder::create([
                'order_number'    => $orderNumber,
                'order_date'      => $request->order_date,
                'dealer_id'       => $request->dealer_id,
                'note'            => $request->note,
                'admin_notes'     => $request->admin_notes,
                'sub_total'       => $subTotal,
                'discount'        => $discount,
                'promotional_discount' => $promotionalDiscount,
                'carrying_charge' => $carryingCharge,
                'grand_total'     => $grandTotal,
                'paid'            => $paid,
                'due'             => $due,
                'status'          => $request->status ?? 'pending',
            ]);

            foreach ($cartItems as $item) {
                $item['dealer_order_id'] = $order->id;
                DealerOrderItem::create($item);
            }

            if (in_array($order->status, ['confirm', 'intransit', 'delivered'])) {
                $order->load('items');
                $this->deductOrderStock($order);
            }

            if ($order->status === 'delivered') {
                app(\App\Services\DealerWalletService::class)->settleDeliveredOrders($order->dealer_id);
            }

            // Log Dealer Order Creation
            OrderActivityService::logCreated(
                order: $order,
                remarks: $order->note ?: $order->admin_notes,
                properties: [
                    'sub_total'       => (float)$order->sub_total,
                    'discount'        => (float)$order->discount,
                    'carrying_charge' => (float)$order->carrying_charge,
                    'grand_total'     => (float)$order->grand_total,
                    'paid'            => (float)$order->paid,
                    'due'             => (float)$order->due,
                    'status'          => $order->status,
                    'items_count'     => count($cartItems)
                ]
            );

            if ($order->paid > 0) {
                $adminId = auth('admin')->id() ?? auth()->id();
                $collection = Collection::create([
                    'collection_no'   => Collection::generateCollectionNo(),
                    'collection_type' => 'dealer',
                    'party_type'      => Dealer::class,
                    'party_id'        => $order->dealer_id,
                    'source_type'     => DealerOrder::class,
                    'source_id'       => $order->id,
                    'amount'          => $order->paid,
                    'payment_method'  => 'Cash',
                    'status'          => 'accepted',
                    'accepted_at'     => now(),
                    'accepted_by'     => $adminId,
                    'payment_date'    => $order->order_date ? $order->order_date->toDateString() : now()->toDateString(),
                    'note'            => "Initial payment on Dealer Order #{$order->order_number}",
                    'created_by'      => $adminId,
                ]);

                DealerOrderPayment::create([
                    'dealer_order_id'              => $order->id,
                    'dealer_wallet_transaction_id' => null,
                    'collection_id'                => $collection->id,
                    'amount'                       => $order->paid,
                    'payment_date'                 => $order->order_date ? $order->order_date->toDateString() : now()->toDateString(),
                    'note'                         => "Initial payment on Dealer Order #{$order->order_number}",
                    'created_by'                   => $adminId,
                ]);

                OrderActivityService::logPayment(
                    order: $order,
                    amount: $order->paid,
                    method: 'Cash',
                    remarks: "Initial deposit/payment on order creation (Collection #{$collection->collection_no})."
                );
            }

            DB::commit();
            toastr()->success('Dealer order created successfully.');
            return redirect()->route('admin.dealer-order.index');
        } catch (\Exception $e) {
            DB::rollBack();
            toastr()->error('Error: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    public function show($id)
    {
        $order = DealerOrder::with(['items.product.gallery', 'items.product.recipe.costSetting.items.costHead', 'dealer', 'collections'])->findOrFail($id);
        $workers = \App\Models\Worker::where('status', 1)->get();
        $setting = \App\Models\WebSetting::first();

        $refNumber = trim($order->order_number ?? '');
        $refVariants = array_unique(array_filter([$refNumber, '#' . ltrim($refNumber, '#'), ltrim($refNumber, '#')]));
        $assignedWorkersByProduct = [];

        if (!empty($refVariants)) {
            $mfgItems = \App\Models\ManufactureOrderItem::with(['manufacture.worker'])
                ->whereIn('reff_invoice', $refVariants)
                ->whereHas('manufacture')
                ->get();

            foreach ($mfgItems as $mfgItem) {
                $mfg = $mfgItem->manufacture;
                if (!$mfg || !$mfgItem->product_id) {
                    continue;
                }
                $rawPart = strtolower(trim($mfgItem->part_type ?? ''));
                $partKey = in_array($rawPart, ['finishing', 'finishing part'], true)
                    ? 'finishing'
                    : (in_array($rawPart, ['body', 'body part'], true)
                        ? 'body'
                        : ((int) ($mfg->worker->type ?? 0) === 1 ? 'finishing' : 'body'));

                $assignedWorkersByProduct[$mfgItem->product_id][$partKey] = [
                    'manufacture_id' => $mfg->id,
                    'invoice_no'     => $mfg->invoice_no,
                    'worker_id'      => $mfg->worker_id,
                    'worker_name'    => $mfg->worker->name ?? 'Unknown Worker',
                    'part_type'      => $partKey,
                ];
            }

            // Fallback for legacy manufactures without ManufactureOrderItem rows
            $legacyMfgs = \App\Models\Manufacture::with('worker')
                ->whereIn('reff_invoice', $refVariants)
                ->whereNotNull('product_id')
                ->doesntHave('items')
                ->get();

            foreach ($legacyMfgs as $mfg) {
                $partKey = ((float) $mfg->finishing_total > 0 && (float) $mfg->body_total <= 0)
                    ? 'finishing'
                    : ((int) ($mfg->worker->type ?? 0) === 1 ? 'finishing' : 'body');

                if (!isset($assignedWorkersByProduct[$mfg->product_id][$partKey])) {
                    $assignedWorkersByProduct[$mfg->product_id][$partKey] = [
                        'manufacture_id' => $mfg->id,
                        'invoice_no'     => $mfg->invoice_no,
                        'worker_id'      => $mfg->worker_id,
                        'worker_name'    => $mfg->worker->name ?? 'Unknown Worker',
                        'part_type'      => $partKey,
                    ];
                }
            }
        }

        $assignedProductIds = array_keys($assignedWorkersByProduct);

        return view('admin.dealer-order.show', compact('order', 'workers', 'setting', 'assignedProductIds', 'assignedWorkersByProduct'));
    }

    public function edit($id)
    {
        $order = DealerOrder::with(['items.product.recipe', 'dealer'])->findOrFail($id);

        if (!in_array($order->status, ['pending', 'confirm', 'intransit'])) {
            toastr()->warning('Delivered or cancelled orders cannot be edited.');
            return redirect()->route('admin.dealer-order.index');
        }

        $dealers     = Dealer::orderBy('shop_name')->get();
        $categories  = \App\Models\Category::orderBy('name')->get();
        $calculator  = app(\App\Services\ProductPriceCalculator::class);

        $existingCollections = Collection::where(function ($q) use ($order) {
            $q->where(function ($sub) use ($order) {
                $sub->where('source_type', DealerOrder::class)
                    ->where('source_id', $order->id);
            })->orWhere(function ($sub) use ($order) {
                $sub->where('collection_type', 'dealer')
                    ->where('party_id', $order->dealer_id)
                    ->where('note', 'like', '%' . $order->order_number . '%');
            });
        })->latest('id')->get();

        $dealerWalletBalance = (float) (optional($order->dealer)->wallet_balance ?? 0);

        $rawProducts = Product::with(['recipe.items.rawMaterialProduct', 'recipe.costSetting.items', 'category'])
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        $products = [];
        foreach ($rawProducts as $p) {
            $regularPrice = 0;
            $specialPrice = 0;

            if ($p->is_manufacturer && $p->recipe) {
                try {
                    $quote = $calculator->quote($p->id);
                    $regularPrice = (float) ($quote['regular_dealer_price'] ?? 0);
                    $specialPrice = (float) ($quote['special_dealer_price'] ?? 0);
                } catch (\Exception $e) {
                    $regularPrice = 0;
                    $specialPrice = 0;
                }
            } else {
                $basePrice = (float) ($p->selling_price ?? 0);
                $regularPrice = $basePrice;
                $specialPrice = $basePrice;
            }

            // Exclude products where price is 0 or less
            if ($regularPrice <= 0 && $specialPrice <= 0) {
                continue;
            }

            $pImg = $p->featured_image ? asset(config('imagepath.product') . $p->featured_image) : null;
            $mfgImg = null;
            if ($p->is_manufacturer && $p->recipe) {
                $mImgs = $p->recipe->manufacture_images;
                if (is_string($mImgs)) {
                    $mImgs = json_decode($mImgs, true);
                }
                if (is_array($mImgs) && count($mImgs) > 0 && !empty($mImgs[0])) {
                    $mfgImg = asset($mImgs[0]);
                }
            }

            $products[] = [
                'id'                   => $p->id,
                'name'                 => $p->name,
                'model_no'             => $p->model_no,
                'category_id'          => $p->category_id,
                'category_name'        => $p->category ? $p->category->name : 'General',
                'is_manufacturer'      => $p->is_manufacturer ? 1 : 0,
                'featured_image'       => $pImg,
                'manufacture_image'    => $mfgImg,
                'regular_dealer_price' => $regularPrice,
                'special_dealer_price' => $specialPrice,
                'stock'                => $p->is_manufacturer ? 'Made to Order' : ($p->stock ?? 0),
                'stock_qty'            => (int) ($p->stock ?? 0),
            ];
        }

        $promotionalOffers = app(\App\Services\PromotionalDiscountService::class)
            ->activeOffersForFrontend($order->order_date ? \Carbon\Carbon::parse($order->order_date) : null);

        return view('admin.dealer-order.edit', compact('order', 'dealers', 'categories', 'products', 'promotionalOffers', 'existingCollections', 'dealerWalletBalance'));
    }

    public function update(Request $request, $id)
    {
        $order = DealerOrder::with('items')->findOrFail($id);

        if (!in_array($order->status, ['pending', 'confirm', 'intransit'])) {
            toastr()->error('Delivered or cancelled orders cannot be edited.');
            return back();
        }

        $request->validate([
            'order_date'          => 'required|date',
            'dealer_id'           => 'required|exists:dealers,id',
            'status'              => 'nullable|in:pending,confirm,intransit,delivered,cancelled',
            'carrying_charge'     => 'nullable|numeric|min:0',
            'discount'            => 'nullable|numeric|min:0',
            'paid'                => 'nullable|numeric|min:0',
            'items'               => 'required|array|min:1',
            'items.*.product_id'  => 'required|exists:products,id',
            'items.*.qty'         => 'required|integer|min:1',
            'items.*.price'       => 'required|numeric|min:0',
            // Payment fields (Collection from Dealer Order)
            'payment_amount'      => 'nullable|numeric|min:0',
            'payment_method'      => 'nullable|in:Cash,Bank,bKash,Nagad,Rocket',
            'payment_date'        => 'nullable|date',
            'payment_status'      => 'nullable|in:pending,accepted',
            'transaction_id'      => 'nullable|string|max:191',
            'bank_name'           => 'nullable|string|max:191',
            'account_no'          => 'nullable|string|max:191',
            'payment_note'        => 'nullable|string|max:1000',
        ]);

        $paymentAmount = (float) ($request->payment_amount ?? 0);
        if ($paymentAmount > 0) {
            $paymentMethod = $request->payment_method ?? 'Cash';
            if ($paymentMethod === 'Bank' && empty($request->bank_name)) {
                toastr()->error('Bank Name is required when payment method is Bank Transfer.');
                return back()->withInput();
            }
            if (in_array($paymentMethod, ['bKash', 'Nagad', 'Rocket']) && empty($request->transaction_id)) {
                toastr()->error('Transaction ID (TrxID) is required for mobile payments.');
                return back()->withInput();
            }
        }

        $oldStatus = $order->status;
        $newStatus = $request->status ?? $order->status;

        $stockService = app(\App\Services\StockService::class);

        try {
            DB::beginTransaction();

            // If old status had deducted stock, restore old items first so availability check reflects real stock
            if (in_array($oldStatus, ['confirm', 'intransit', 'delivered'])) {
                $this->restoreOrderStock($order);
            }

            if (in_array($newStatus, ['confirm', 'intransit', 'delivered'])) {
                $stockErrors = $stockService->validateAvailability($request->items);
                if (!empty($stockErrors)) {
                    DB::rollBack();
                    toastr()->error(implode(' ', $stockErrors));
                    return back()->withInput();
                }
            }

            $subTotal = 0;
            $cartItems = [];

            foreach ($request->items as $item) {
                $qty = (int) $item['qty'];
                $price = (float) $item['price'];
                $lineTotal = $price * $qty;
                $subTotal += $lineTotal;

                $cartItems[] = [
                    'product_id' => $item['product_id'],
                    'qty'        => $qty,
                    'price'      => $price,
                    'total'      => $lineTotal,
                ];
            }

            $carryingCharge = (float) ($request->carrying_charge ?? 0);
            $discount       = (float) ($request->discount ?? 0);
            $promoCalc = app(\App\Services\PromotionalDiscountService::class)->calculateForItems(
                $cartItems,
                \Carbon\Carbon::parse($request->order_date)
            );
            $promotionalDiscount = (float) $promoCalc['total'];
            foreach ($cartItems as $i => $row) {
                $cartItems[$i]['promotional_discount'] = (float) ($promoCalc['lines'][$i]['discount'] ?? 0);
            }
            $grandTotal     = max(0, ($subTotal - $discount - $promotionalDiscount) + $carryingCharge);
            $currentPaid    = (float) ($order->paid ?? 0);
            $due            = max(0, $grandTotal - $currentPaid);

            $order->update([
                'order_date'           => $request->order_date,
                'dealer_id'            => $request->dealer_id,
                'note'                 => $request->note,
                'admin_notes'          => $request->admin_notes,
                'sub_total'            => $subTotal,
                'discount'             => $discount,
                'promotional_discount' => $promotionalDiscount,
                'carrying_charge'      => $carryingCharge,
                'grand_total'          => $grandTotal,
                'paid'                 => $currentPaid,
                'due'                  => $due,
                'status'               => $newStatus,
            ]);

            $order->items()->delete();
            foreach ($cartItems as $item) {
                $item['dealer_order_id'] = $order->id;
                DealerOrderItem::create($item);
            }

            if (in_array($newStatus, ['confirm', 'intransit', 'delivered'])) {
                $order->load('items');
                $this->deductOrderStock($order);
            }

            // Handle Collection / Payment linked to Dealer Wallet
            $createdCollection = null;
            if ($paymentAmount > 0) {
                $walletService = app(\App\Services\DealerWalletService::class);
                $paymentStatus = $request->payment_status ?? 'pending';
                $paymentMethod = $request->payment_method ?? 'Cash';
                $adminId       = auth('admin')->id() ?? auth()->id();

                $depositResult = $walletService->deposit(
                    (int) $order->dealer_id,
                    $paymentAmount,
                    $paymentMethod,
                    [
                        'status'         => $paymentStatus,
                        'payment_date'   => $request->payment_date ?? now()->toDateString(),
                        'transaction_id' => $request->transaction_id,
                        'bank_name'      => $request->bank_name,
                        'account_no'     => $request->account_no,
                        'note'           => $request->payment_note ?: "Collection via Order #{$order->order_number}",
                        'source_type'    => \App\Models\DealerOrder::class,
                        'source_id'      => $order->id,
                        'created_by'     => $adminId,
                    ]
                );

                $createdCollection = $depositResult['collection'] ?? null;
            }

            // If status changed to delivered, trigger FIFO wallet auto-settlement
            if ($newStatus === 'delivered') {
                app(\App\Services\DealerWalletService::class)->settleDeliveredOrders($order->dealer_id, auth('admin')->id() ?? auth()->id());
            }

            // Refresh order instance to reflect any settled payments
            $order->refresh();
            $order->due = max(0, (float) $order->grand_total - (float) $order->paid);
            $order->save();

            if ($oldStatus !== $newStatus) {
                OrderActivityService::logStatusChange(
                    order: $order,
                    fromStatus: $oldStatus,
                    toStatus: $newStatus,
                    remarks: "Status changed during order edit."
                );
            }

            OrderActivityService::logUpdated(
                order: $order,
                description: "Dealer Order {$order->order_number} details and items were updated by staff.",
                changes: [
                    'grand_total' => (float)$order->grand_total,
                    'paid'        => (float)$order->paid,
                    'due'         => (float)$order->due,
                    'status'      => $order->status,
                    'items_count' => count($cartItems),
                ],
                remarks: $order->note ?: $order->admin_notes
            );

            if ($createdCollection) {
                OrderActivityService::logPayment(
                    order: $order,
                    amount: $paymentAmount,
                    method: $paymentMethod ?? 'Cash',
                    remarks: "Collection #{$createdCollection->collection_no} recorded (" . ucfirst($createdCollection->status) . ")."
                );
            }

            DB::commit();

            if ($createdCollection) {
                if ($createdCollection->status === 'pending') {
                    toastr()->info('Collection #' . $createdCollection->collection_no . ' (৳ ' . number_format($paymentAmount, 2) . ') recorded as Pending.');
                } else {
                    toastr()->success('Collection #' . $createdCollection->collection_no . ' (৳ ' . number_format($paymentAmount, 2) . ') accepted & credited to dealer wallet.');
                }
            }

            toastr()->success('Dealer order updated successfully.');
            return redirect()->route('admin.dealer-order.index');
        } catch (\Exception $e) {
            DB::rollBack();
            toastr()->error('Error: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    public function updateItem(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:dealer_order_items,id',
            'confirm_qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string'
        ]);

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $item = DealerOrderItem::findOrFail($request->item_id);
            $order = DealerOrder::with('items')->findOrFail($item->dealer_order_id);

            if (in_array($order->status, ['delivered', 'cancelled'])) {
                \Illuminate\Support\Facades\DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot update items of a delivered or cancelled order.',
                ], 403);
            }

            $oldQty = (int) $item->qty;
            $qty = $request->confirm_qty !== null ? (int) $request->confirm_qty : $oldQty;
            $diff = $qty - $oldQty;

            if (in_array($order->status, ['confirm', 'intransit']) && $diff !== 0) {
                $stockService = app(\App\Services\StockService::class);
                if ($diff > 0) {
                    $stockErrors = $stockService->validateAvailability([
                        ['product_id' => $item->product_id, 'qty' => $diff],
                    ]);
                    if (!empty($stockErrors)) {
                        \Illuminate\Support\Facades\DB::rollBack();
                        return response()->json(['success' => false, 'message' => implode(' ', $stockErrors)], 422);
                    }
                    $stockService->recordOut(
                        $item->product_id,
                        $diff,
                        'dealer_order',
                        $order->id,
                        $order->order_number,
                        "Dealer order item qty increased (+{$diff}): {$order->order_number}",
                        auth('admin')->id() ?? auth()->id(),
                        false
                    );
                } else {
                    $stockService->recordReversal(
                        $item->product_id,
                        abs($diff),
                        'dealer_order',
                        $order->id,
                        $order->order_number,
                        "Dealer order item qty decreased ({$diff}) - stock restored: {$order->order_number}"
                    );
                }
            }

            $item->update([
                'qty' => $qty,
                'confirm_qty' => $qty,
                'total' => $item->price * $qty,
                'note' => $request->note
            ]);

            // Recalculate Order Totals (including promotional discount)
            $order->load('items');
            $subTotal = DealerOrderItem::where('dealer_order_id', $order->id)->sum('total');
            $promoCalc = app(\App\Services\PromotionalDiscountService::class)->calculateForItems(
                $order->items->map(fn ($row) => [
                    'product_id' => $row->product_id,
                    'qty' => $row->qty,
                    'price' => $row->price,
                ])->all(),
                $order->order_date ? \Carbon\Carbon::parse($order->order_date) : null
            );
            $promotionalDiscount = (float) $promoCalc['total'];
            foreach ($order->items->values() as $i => $row) {
                $row->update([
                    'promotional_discount' => (float) ($promoCalc['lines'][$i]['discount'] ?? 0),
                ]);
            }
            $grandTotal = max(0, ($subTotal - (float) $order->discount - $promotionalDiscount) + (float) $order->carrying_charge);
            $due = max(0, $grandTotal - (float) $order->paid);

            $order->update([
                'sub_total' => $subTotal,
                'promotional_discount' => $promotionalDiscount,
                'grand_total' => $grandTotal,
                'due' => $due
            ]);

            $productName = $item->product->name ?? ('Product #' . $item->product_id);
            OrderActivityService::logItemUpdated(
                order: $order,
                description: "Item '{$productName}' quantity updated to {$qty} for Dealer Order {$order->order_number}.",
                itemData: [
                    'item_id'    => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $productName,
                    'qty'        => $qty,
                    'price'      => (float)$item->price,
                    'total'      => (float)$item->total,
                ],
                remarks: $request->note
            );

            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => 'Item and order totals updated successfully']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function destroy($id, SoftDeleteService $softDeleteService)
    {
        try {
            DB::beginTransaction();
            $order = DealerOrder::with('items')->findOrFail($id);

            if ($order->status == 'delivered') {
                DB::rollBack();
                return response()->json(['message' => 'Delivered orders cannot be deleted.'], 403);
            }

            if (in_array($order->status, ['confirm', 'intransit', 'delivered'])) {
                $this->restoreOrderStock($order);
            }

            $result = $softDeleteService->delete($order, $this->trashModuleKey());
            if (! $result['success']) {
                DB::rollBack();
                return response()->json($result, 422);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => $result['message']]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage() ?: 'Something went wrong.'], 500);
        }
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:dealer_orders,id',
            'status'   => 'required|in:pending,confirm,intransit,delivered,cancelled',
        ]);
        $order = DealerOrder::with('items.product')->findOrFail($request->order_id);

        if ($order->status == 'delivered') return response()->json(['success' => false, 'message' => 'LOCKED: Status cannot be changed after delivery.'], 403);

        $oldStatus = $order->status;
        $newStatus = $request->status;

        if ($oldStatus === $newStatus) {
            return response()->json(['success' => true, 'message' => 'Status unchanged']);
        }

        $stockService = app(\App\Services\StockService::class);

        try {
            DB::beginTransaction();

            // Moving to confirm, intransit, or delivered -> check non-mfg availability and deduct
            if (!in_array($oldStatus, ['confirm', 'intransit', 'delivered']) && in_array($newStatus, ['confirm', 'intransit', 'delivered'])) {
                $items = $order->items->map(fn($it) => ['product_id' => $it->product_id, 'qty' => $it->qty])->toArray();
                $stockErrors = $stockService->validateAvailability($items);
                if (!empty($stockErrors)) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => implode(' ', $stockErrors)], 422);
                }
                $this->deductOrderStock($order);
            }

            // Moving to pending or cancelled from confirmed/intransit/delivered -> restore stock
            if (in_array($oldStatus, ['confirm', 'intransit', 'delivered']) && in_array($newStatus, ['pending', 'cancelled'])) {
                $this->restoreOrderStock($order);
            }

            $order->update(['status' => $newStatus]);

            // Log Status Change
            OrderActivityService::logStatusChange(
                order: $order,
                fromStatus: $oldStatus,
                toStatus: $newStatus,
                remarks: "Status updated to " . ucfirst($newStatus)
            );

            // If status changed to delivered, auto-settle from dealer wallet (FIFO)
            if ($newStatus === 'delivered') {
                app(\App\Services\DealerWalletService::class)->settleDeliveredOrders($order->dealer_id);

                // System-generated activity for automated wallet settlement
                OrderActivityService::log(
                    order: $order,
                    action: 'delivered',
                    description: "Delivered order auto-settlement processed against Dealer wallet balance by System.",
                    fromStatus: null,
                    toStatus: 'delivered',
                    remarks: "Automated FIFO wallet settlement execution.",
                    properties: ['auto_settled' => true],
                    actor: [
                        'id'   => null,
                        'name' => 'System / Automated Activity',
                        'type' => 'system'
                    ]
                );
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Status updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function deductOrderStock(DealerOrder $order): void
    {
        $stockService = app(\App\Services\StockService::class);
        foreach ($order->items as $item) {
            $stockService->recordOut(
                $item->product_id,
                $item->qty,
                'dealer_order',
                $order->id,
                $order->order_number,
                "Dealer order confirmed/delivered: {$order->order_number}",
                null,
                false
            );
        }
    }

    private function restoreOrderStock(DealerOrder $order): void
    {
        $stockService = app(\App\Services\StockService::class);
        foreach ($order->items as $item) {
            $stockService->recordReversal(
                $item->product_id,
                $item->qty,
                'dealer_order',
                $order->id,
                $order->order_number,
                "Dealer order cancelled/reverted - stock restored: {$order->order_number}"
            );
        }
    }

    public function exportPdf($id)
    {
        $order = DealerOrder::with(['items.product', 'dealer'])->findOrFail($id);
        $pdf = Pdf::loadView('admin.dealer-order.pdf', compact('order'));
        return $pdf->download('Invoice-' . $order->order_number . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $fileName = 'dealer_orders_' . date('Y-m-d') . '.csv';
        $query = DealerOrder::with(['dealer', 'items'])->latest();

        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $orders = $query->get();

        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=' . $fileName,
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = ['Order No', 'Order Date', 'Dealer Name', 'Dealer Phone', 'Qty', 'Sub Total', 'Discount', 'Promotional Discount', 'Carrying Charge', 'Grand Total', 'Paid', 'Due', 'Status'];

        $callback = function () use ($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->order_date->format('Y-m-d'),
                    $order->dealer->shop_name ?? ($order->dealer->name ?? 'N/A'),
                    $order->dealer->phone ?? 'N/A',
                    $order->items->sum('qty'),
                    $order->sub_total,
                    $order->discount,
                    $order->promotional_discount ?? 0,
                    $order->carrying_charge,
                    $order->grand_total,
                    $order->paid,
                    $order->due,
                    ucfirst($order->status),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportListPdf(Request $request)
    {
        $query = DealerOrder::with(['dealer', 'items'])->latest();

        if ($request->order_number) {
            $query->where('order_number', 'LIKE', '%' . $request->order_number . '%');
        }
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }

        $orders = $query->get();
        $filters = [
            'order_number' => $request->order_number,
            'start_date'   => $request->start_date,
            'end_date'     => $request->end_date,
            'status'       => $request->status,
        ];

        $pdf = Pdf::loadView('admin.dealer-order.list_pdf', compact('orders', 'filters'))
            ->setPaper('a4', 'landscape');
        return $pdf->download('dealer_orders_' . date('Y-m-d') . '.pdf');
    }
}
