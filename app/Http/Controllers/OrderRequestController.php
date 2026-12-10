<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use Illuminate\Http\Request;

class OrderRequestController extends Controller
{
    use AuthorizesAdminModule;

    protected $orderRequestService;

    public function __construct(\App\Services\OrderRequestService $orderRequestService)
    {
        $this->authorizeAdminModule('order_request', [
            'order_request.edit' => ['confirm'],
            'order_request.create' => ['createDraft'],
        ]);
        $this->orderRequestService = $orderRequestService;
    }

    /**
     * FEATURE 2: ADMIN PANEL - REQUEST LIST
     * Use AJAX DataTable
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = \App\Models\OrderRequest::has('items')->with(['dealer', 'items.product'])->latest();

            // Filter logic
            if ($request->filled('request_number')) {
                $search = $request->request_number;
                $query->where(function ($q) use ($search) {
                    $q->where('request_number', 'like', '%' . $search . '%')
                      ->orWhere('id', 'like', '%' . $search . '%');
                });
            }
            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }
            if ($request->filled('dealer_search')) {
                $kw = trim($request->dealer_search);
                $query->whereHas('dealer', function ($q) use ($kw) {
                    $q->where('name', 'like', "%{$kw}%")
                      ->orWhere('shop_name', 'like', "%{$kw}%")
                      ->orWhere('phone', 'like', "%{$kw}%");
                });
            }

            return datatables()->of($query)
                ->addIndexColumn()
                ->addColumn('request_info', function ($row) {
                    $num = $row->request_number ?? '#'.$row->id;
                    $date = $row->created_at ? $row->created_at->format('d M, Y h:i A') : 'N/A';
                    return "<div class='font-weight-bold text-primary'>{$num}</div><div class='small text-dark'>{$date}</div>";
                })
                ->addColumn('dealer_info', function ($row) {
                    $dealer = $row->dealer;
                    $name = e($dealer->name ?? 'N/A');
                    $shop = e($dealer->shop_name ?? 'N/A');
                    $phone = e($dealer->phone ?? 'N/A');

                    $initials = strtoupper(mb_substr(trim($dealer->name ?? $dealer->shop_name ?? 'D'), 0, 2));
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
                                    '<div>' . $name . '</div>' .
                                    '<div><i data-feather="shopping-bag" style="width:13px;height:13px;margin-right:3px;"></i>' . $shop . '</div>' .
                                    '<div><i data-feather="phone" style="width:13px;height:13px;margin-right:3px;"></i>' . $phone . '</div>' .
                                '</div>' .
                            '</div>';
                })
                ->addColumn('total_items', function ($row) {
                    $pendingCount = $row->items->filter(fn($i) => ($i->requested_qty - $i->confirmed_qty) > 0)->count();
                    return '<span class="badge badge-light-secondary">' . $pendingCount . ' items</span>';
                })

                 ->addColumn('total_amount', function ($row) {
                    $priceCalculator = app(\App\Services\ProductPriceCalculator::class);
                    $total = 0;
                    foreach ($row->items as $item) {
                        $pendingQty = max(0, $item->requested_qty - $item->confirmed_qty);
                        if ($pendingQty <= 0) continue;
                        $unitPrice = 0;
                        if ($item->product) {
                            if ($item->product->is_manufacturer == 1) {
                                try {
                                    $priceData = $priceCalculator->calculate($item->product_id, $row->dealer_id);
                                    $unitPrice = $priceData['dealer_price'];
                                } catch (\Exception $e) { $unitPrice = 0; }
                            } else {
                                $unitPrice = $item->product->selling_price ?? 0;
                            }
                        }
                        $total += ($unitPrice * $pendingQty);
                    }
                    return '<span class="font-weight-bolder text-primary">' . number_format($total, 0) . ' <small class="text-dark">TK</small></span>';
                })
                ->addColumn('status_badge', function ($row) {
                    if ($row->status == 1 || $row->status === 'confirmed' || strtolower($row->status) === 'confirm') {
                        return '<span class="badge badge-light-success">Confirmed</span>';
                    } elseif ($row->status == 0 || $row->status === 'pending') {
                        return '<span class="badge badge-light-warning">Pending</span>';
                    } else {
                        return '<span class="badge badge-light-secondary">'.ucfirst($row->status).'</span>';
                    }
                })
                ->addColumn('action', function ($row) {
                    $reqNo = $row->request_number ?? ('#' . $row->id);
                    return '<div class="d-inline-flex align-items-center" style="gap: 4px;">
                                <a href="'.route('admin.order-requests.show', $row->id).'" class="btn btn-sm btn-outline-primary" style="padding: 0.3rem 0.6rem;">
                                    <i data-feather="eye" style="width: 14px; height: 14px; margin-right: 4px;"></i> Details
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-info view-order-history" data-order-id="'.$row->id.'" data-order-type="order_request" data-order-number="'.$reqNo.'" style="padding: 0.3rem 0.6rem;" title="View History">
                                    <i data-feather="clock" style="width: 14px; height: 14px; margin-right: 4px;"></i> History
                                </button>
                            </div>';
                })
                ->filterColumn('dealer.name', function ($q, $keyword) {
                    $q->whereHas('dealer', function ($sub) use ($keyword) {
                        $sub->where('name', 'like', "%{$keyword}%")
                            ->orWhere('shop_name', 'like', "%{$keyword}%")
                            ->orWhere('phone', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['request_info', 'dealer_info', 'total_items', 'total_amount', 'status_badge', 'action'])
                ->make(true);
        }

        return view('admin.order-requests.index');
    }

    /**
     * FEATURE 3: REQUEST DETAILS PAGE
     */
    public function show($id)
    {
        // Clean up any items that have no pending quantity in this request
        \App\Models\OrderRequestItem::where('order_request_id', $id)
            ->where(function ($q) {
                $q->whereRaw('requested_qty <= confirmed_qty')
                  ->orWhere('requested_qty', '<=', 0);
            })->delete();

        $orderRequest = \App\Models\OrderRequest::with(['dealer', 'items.product'])->find($id);
        if (!$orderRequest || $orderRequest->items->count() === 0) {
            if ($orderRequest) {
                $orderRequest->delete();
            }
            return redirect()->route('admin.order-requests.index')->with('warning', 'Order request has no items and was removed.');
        }
        $promotionalOffers = app(\App\Services\PromotionalDiscountService::class)->activeOffersForFrontend();

        return view('admin.order-requests.show', compact('orderRequest', 'promotionalOffers'));
    }

    /**
     * FEATURE 4 & 5 & 6: PARTIAL ORDER CONFIRMATION
     */
    public function confirm(Request $request, $id)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.order_request_item_id' => 'required|exists:order_request_items,id',
            'items.*.confirm_qty' => 'required|integer|min:0',
            'order_note' => 'nullable|string',
            'admin_note' => 'nullable|string',
        ]);

        try {
            $order = $this->orderRequestService->confirmOrderRequest($id, $request->items, $request->order_note, $request->admin_note);

            if ($request->ajax()) {
                $orderRequestExists = \App\Models\OrderRequest::where('id', $id)->exists();
                return response()->json([
                    'success'       => true,
                    'message'       => 'Order confirmed successfully!',
                    'order_id'      => $order->id,
                    'order_number'  => $order->order_number,
                    'all_confirmed' => !$orderRequestExists,
                    'redirect_url'  => route('admin.order-requests.index'),
                ]);
            }

            return redirect()->route('admin.order-requests.index')->with('success', 'Order created/confirmed successfully!');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Create a Draft Order from selected items & quantities.
     */
    public function createDraft(Request $request, $id)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.order_request_item_id' => 'required|exists:order_request_items,id',
            'items.*.confirm_qty' => 'required|integer|min:0',
            'order_note' => 'nullable|string',
            'admin_note' => 'nullable|string',
        ]);

        try {
            $draftOrder = $this->orderRequestService->createDraftOrder(
                $id,
                $request->items,
                $request->order_note,
                $request->admin_note
            );

            $orderRequestExists = \App\Models\OrderRequest::where('id', $id)->exists();

            return response()->json([
                'success'      => true,
                'message'      => 'Draft order created successfully!',
                'draft_id'     => $draftOrder->id,
                'draft_number' => $draftOrder->draft_number,
                'print_url'    => route('admin.draft-orders.print', $draftOrder->id),
                'download_url' => route('admin.draft-orders.export-pdf', $draftOrder->id),
                'all_drafted'  => !$orderRequestExists,
                'redirect_url' => route('admin.order-requests.index'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
