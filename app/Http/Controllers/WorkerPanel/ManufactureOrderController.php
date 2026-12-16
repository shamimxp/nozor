<?php

namespace App\Http\Controllers\WorkerPanel;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\Manufacture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ManufactureOrderController extends Controller
{
    /**
     * Level 1: Dealer-wise grouped summary of Assigned Manufacture Orders for the logged-in worker.
     */
    public function index(Request $request)
    {
        $worker = Auth::guard('worker')->user();

        if ($request->ajax()) {
            $baseQuery = Manufacture::where('worker_id', $worker->id);

            if ($request->filled('start_date')) {
                $baseQuery->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $baseQuery->whereDate('created_at', '<=', $request->end_date);
            }

            $grouped = (clone $baseQuery)
                ->select(
                    DB::raw('COALESCE(dealer_id, 0) as dealer_key'),
                    DB::raw('COUNT(*) as total_orders'),
                    DB::raw('SUM(CASE WHEN collected_by IS NULL AND (received_qty IS NULL OR received_qty <= 0) THEN 1 ELSE 0 END) as pending_orders'),
                    DB::raw('SUM(CASE WHEN collected_by IS NULL AND received_qty > 0 AND received_qty < manufacture_qty THEN 1 ELSE 0 END) as partial_orders'),
                    DB::raw('SUM(CASE WHEN collected_by IS NOT NULL THEN 1 ELSE 0 END) as collected_orders'),
                    DB::raw('COALESCE(SUM(manufacture_qty), 0) as total_qty'),
                    DB::raw('COALESCE(SUM(COALESCE(received_qty, 0)), 0) as total_received_qty'),
                    DB::raw('COALESCE(SUM(grand_total), 0) as total_amount'),
                    DB::raw('MAX(created_at) as latest_order_at')
                )
                ->groupBy(DB::raw('COALESCE(dealer_id, 0)'))
                ->orderByDesc('pending_orders')
                ->orderByDesc('partial_orders')
                ->orderByDesc('latest_order_at')
                ->get();

            $dealerIds = $grouped->pluck('dealer_key')->filter(fn ($id) => (int) $id > 0)->values()->all();
            $dealersMap = !empty($dealerIds)
                ? Dealer::whereIn('id', $dealerIds)->get()->keyBy('id')
                : collect();

            $statusFilter = trim((string) $request->input('status', ''));
            $search = mb_strtolower(trim((string) ($request->input('search_text') ?: $request->input('search.value', ''))));

            $rows = $grouped->map(function ($row) use ($dealersMap) {
                $dealerKey = (int) $row->dealer_key;
                $dealer = $dealerKey > 0 ? $dealersMap->get($dealerKey) : null;

                return [
                    'dealer_key'         => $dealerKey,
                    'dealer'             => $dealer,
                    'dealer_name'        => $dealer?->name ?? ($dealerKey === 0 ? 'General / Stock Orders' : 'Dealer #' . $dealerKey),
                    'shop_name'          => $dealer?->shop_name ?? '',
                    'phone'              => $dealer?->phone ?? '',
                    'total_orders'       => (int) $row->total_orders,
                    'pending_orders'     => (int) $row->pending_orders,
                    'partial_orders'     => (int) $row->partial_orders,
                    'collected_orders'   => (int) $row->collected_orders,
                    'total_qty'          => (int) $row->total_qty,
                    'total_received_qty' => (int) $row->total_received_qty,
                    'total_amount'       => (float) $row->total_amount,
                    'latest_order_at'    => $row->latest_order_at,
                ];
            })->filter(function ($item) use ($statusFilter, $search) {
                if ($statusFilter === 'pending' && $item['pending_orders'] <= 0) {
                    return false;
                }
                if ($statusFilter === 'partial' && $item['partial_orders'] <= 0) {
                    return false;
                }
                if ($statusFilter === 'collected' && $item['collected_orders'] <= 0) {
                    return false;
                }
                if ($search !== '') {
                    $haystack = mb_strtolower($item['dealer_name'] . ' ' . $item['shop_name'] . ' ' . $item['phone']);
                    if (!str_contains($haystack, $search)) {
                        return false;
                    }
                }
                return true;
            })->values();

            $summary = [
                'dealers_count'    => $rows->count(),
                'total_orders'     => $rows->sum('total_orders'),
                'pending_orders'   => $rows->sum('pending_orders'),
                'partial_orders'   => $rows->sum('partial_orders'),
                'collected_orders' => $rows->sum('collected_orders'),
            ];

            return DataTables::of($rows)
                ->addIndexColumn()
                ->addColumn('dealer_info', function ($row) {
                    /** @var Dealer|null $dealer */
                    $dealer = $row['dealer'];
                    $avatar = $dealer
                        ? $dealer->avatarHtml(44, true)
                        : '<div style="width:44px;height:44px;min-width:44px;border-radius:50%;background:#eef2f7;border:1px solid #cbd5e1;color:#111c38;font-weight:700;font-size:13px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">GS</div>';

                    $meta = [];
                    if (!empty($row['shop_name'])) {
                        $meta[] = e($row['shop_name']);
                    }
                    if (!empty($row['phone'])) {
                        $meta[] = e($row['phone']);
                    }
                    $metaHtml = !empty($meta) ? '<div class="text-muted small">' . implode(' &bull; ', $meta) . '</div>' : '';

                    return '<div class="d-flex align-items-center" style="gap: 10px;">'
                        . $avatar
                        . '<div><strong class="text-dark d-block">' . e($row['dealer_name']) . '</strong>' . $metaHtml . '</div>'
                        . '</div>';
                })
                ->addColumn('total_orders_badge', fn ($row) => '<span class="badge badge-light-primary font-weight-bolder">' . $row['total_orders'] . ' Orders</span>')
                ->addColumn('pending_badge', fn ($row) => $row['pending_orders'] > 0
                    ? '<span class="badge badge-light-warning font-weight-bold">' . $row['pending_orders'] . ' Pending</span>'
                    : '<span class="text-muted">0</span>')
                ->addColumn('partial_badge', fn ($row) => $row['partial_orders'] > 0
                    ? '<span class="badge badge-light-info font-weight-bold">' . $row['partial_orders'] . ' Partial</span>'
                    : '<span class="text-muted">0</span>')
                ->addColumn('collected_badge', fn ($row) => $row['collected_orders'] > 0
                    ? '<span class="badge badge-light-success font-weight-bold">' . $row['collected_orders'] . ' Collected</span>'
                    : '<span class="text-muted">0</span>')
                ->addColumn('qty_summary', fn ($row) => '<strong>' . $row['total_qty'] . '</strong> <small class="text-muted">/ ' . $row['total_received_qty'] . ' rec.</small>')
                ->addColumn('total_amount_formatted', fn ($row) => '<strong>৳ ' . number_format($row['total_amount'], 2) . '</strong>')
                ->addColumn('action', function ($row) {
                    return '<a href="' . route('mypanel.manufactures.dealer', $row['dealer_key']) . '" class="btn btn-sm btn-primary text-nowrap">'
                        . '<i data-feather="eye" style="width:14px;height:14px;" class="mr-25"></i> Show Orders'
                        . '</a>';
                })
                ->rawColumns(['dealer_info', 'total_orders_badge', 'pending_badge', 'partial_badge', 'collected_badge', 'qty_summary', 'total_amount_formatted', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $stats = Manufacture::where('worker_id', $worker->id)
            ->select(
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(CASE WHEN collected_by IS NULL AND (received_qty IS NULL OR received_qty <= 0) THEN 1 ELSE 0 END) as pending_orders'),
                DB::raw('SUM(CASE WHEN collected_by IS NULL AND received_qty > 0 AND received_qty < manufacture_qty THEN 1 ELSE 0 END) as partial_orders'),
                DB::raw('SUM(CASE WHEN collected_by IS NOT NULL THEN 1 ELSE 0 END) as collected_orders'),
                DB::raw('COUNT(DISTINCT COALESCE(dealer_id, 0)) as dealers_count')
            )
            ->first();

        $totalOrders = (int) ($stats->total_orders ?? 0);
        $pendingOrders = (int) ($stats->pending_orders ?? 0);
        $partialOrders = (int) ($stats->partial_orders ?? 0);
        $collectedOrders = (int) ($stats->collected_orders ?? 0);
        $dealersCount = (int) ($stats->dealers_count ?? 0);

        return view('mypanel.manufactures.index', compact(
            'worker',
            'totalOrders',
            'pendingOrders',
            'partialOrders',
            'collectedOrders',
            'dealersCount'
        ));
    }

    /**
     * Level 2: All Manufacture Orders assigned to this worker for a specific dealer.
     */
    public function dealerOrders(Request $request, $dealerId)
    {
        $worker = Auth::guard('worker')->user();
        $dealerKey = (int) $dealerId;
        $dealer = $dealerKey > 0 ? Dealer::findOrFail($dealerKey) : null;

        $baseQuery = Manufacture::where('worker_id', $worker->id);
        if ($dealerKey === 0) {
            $baseQuery->whereNull('dealer_id');
        } else {
            $baseQuery->where('dealer_id', $dealerKey);
        }

        if ($request->ajax()) {
            $orders = (clone $baseQuery)->with([
                'product.recipe',
                'items.product.recipe',
                'collectedBy',
                'creator',
            ]);

            $searchText = trim((string) $request->input('search_text', ''));
            if ($searchText !== '') {
                $orders->where(function ($q) use ($searchText) {
                    $q->where('invoice_no', 'LIKE', "%{$searchText}%")
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'LIKE', "%{$searchText}%"))
                        ->orWhereHas('items.product', fn ($ipq) => $ipq->where('name', 'LIKE', "%{$searchText}%"));
                });
            }

            $partType = strtolower(trim((string) $request->input('part_type', '')));
            if (in_array($partType, ['body', 'finishing', 'both'], true)) {
                if ($partType === 'body') {
                    $orders->where(function ($sq) {
                        $sq->whereHas('items', fn ($iq) => $iq->whereIn('part_type', ['body', 'body part', 'Body', 'Body Part']))
                            ->orWhere(fn ($fb) => $fb->where('body_total', '>', 0)->where('finishing_total', '<=', 0));
                    });
                } elseif ($partType === 'finishing') {
                    $orders->where(function ($sq) {
                        $sq->whereHas('items', fn ($iq) => $iq->whereIn('part_type', ['finishing', 'finishing part', 'Finishing', 'Finishing Part']))
                            ->orWhere(fn ($fb) => $fb->where('finishing_total', '>', 0)->where('body_total', '<=', 0));
                    });
                } elseif ($partType === 'both') {
                    $orders->where(function ($sq) {
                        $sq->whereHas('items', fn ($iq) => $iq->whereIn('part_type', ['both', 'Both']))
                            ->orWhere(fn ($fb) => $fb->where('body_total', '>', 0)->where('finishing_total', '>', 0));
                    });
                }
            }

            if ($request->filled('start_date')) {
                $orders->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $orders->whereDate('created_at', '<=', $request->end_date);
            }

            if ($request->filled('status')) {
                if ($request->status === 'pending') {
                    $orders->whereNull('collected_by')
                        ->where(function ($q) {
                            $q->whereNull('received_qty')->orWhere('received_qty', '<=', 0);
                        });
                } elseif ($request->status === 'partial') {
                    $orders->whereNull('collected_by')
                        ->where('received_qty', '>', 0)
                        ->whereColumn('received_qty', '<', 'manufacture_qty');
                } elseif ($request->status === 'collected') {
                    $orders->whereNotNull('collected_by');
                }
            }

            $summaryAgg = (clone $orders)
                ->select(
                    DB::raw('COUNT(*) as total_orders'),
                    DB::raw('SUM(CASE WHEN collected_by IS NULL AND (received_qty IS NULL OR received_qty <= 0) THEN 1 ELSE 0 END) as pending_orders'),
                    DB::raw('SUM(CASE WHEN collected_by IS NULL AND received_qty > 0 AND received_qty < manufacture_qty THEN 1 ELSE 0 END) as partial_orders'),
                    DB::raw('SUM(CASE WHEN collected_by IS NOT NULL THEN 1 ELSE 0 END) as collected_orders')
                )
                ->first();

            return DataTables::of($orders->latest('id'))
                ->addIndexColumn()
                ->addColumn('date', fn ($row) => $row->created_at ? $row->created_at->format('d M Y') : 'N/A')
                ->addColumn('invoice_no', function ($row) {
                    return '<a href="' . route('mypanel.manufactures.show', $row->id) . '" class="badge badge-light-primary font-weight-bolder">' . e($row->invoice_no) . '</a>';
                })
                ->addColumn('manufacture_image', function ($row) {
                    $firstItem = $row->items->first();
                    $product = $firstItem ? $firstItem->product : $row->product;
                    $recipe = $product ? $product->recipe : null;
                    $imgs = $recipe && ! empty($recipe->manufacture_images) ? $recipe->manufacture_images : [];
                    $img = ! empty($imgs) && isset($imgs[0]) ? asset($imgs[0]) : asset('images/no-image.png');
                    $title = $product->name ?? 'Manufacture Image';

                    return '<button type="button" class="btn-zoom-img" data-img="' . e($img) . '" data-title="' . e($title) . '" title="Zoom manufacture image">'
                        . '<img src="' . e($img) . '" alt="' . e($title) . '">'
                        . '</button>';
                })
                ->addColumn('product', function ($row) {
                    $firstItem = $row->items->first();
                    $p = $firstItem ? $firstItem->product : $row->product;

                    return $p ? '<strong class="text-dark">' . e($p->name) . '</strong>' : 'N/A';
                })
                ->addColumn('part_type', function ($row) {
                    $firstItem = $row->items->first();
                    $type = strtolower($firstItem ? ($firstItem->part_type ?? '') : '');
                    if (! $type) {
                        if ($row->body_total > 0 && $row->finishing_total > 0) {
                            $type = 'both';
                        } elseif ($row->body_total > 0) {
                            $type = 'body';
                        } elseif ($row->finishing_total > 0) {
                            $type = 'finishing';
                        }
                    }
                    if (in_array($type, ['body', 'body part'], true)) {
                        return '<span class="badge badge-light-info font-weight-bold">Body Part</span>';
                    }
                    if (in_array($type, ['finishing', 'finishing part'], true)) {
                        return '<span class="badge badge-light-primary font-weight-bold">Finishing Part</span>';
                    }
                    if ($type === 'both') {
                        return '<span class="badge badge-light-success font-weight-bold">Both</span>';
                    }

                    return '<span class="badge badge-light-secondary font-weight-bold">' . e(ucfirst($type ?: 'N/A')) . '</span>';
                })
                ->addColumn('manufacture_qty', fn ($row) => '<span class="badge badge-light-primary font-weight-bold">' . (int) $row->manufacture_qty . ' pcs</span>')
                ->addColumn('received_qty', fn ($row) => '<span class="badge badge-light-success font-weight-bold">' . (int) ($row->received_qty ?? 0) . ' pcs</span>')
                ->addColumn('total_price', fn ($row) => '<strong>৳ ' . number_format($row->grand_total, 2) . '</strong>')
                ->addColumn('collection_status', function ($row) {
                    if ($row->collected_by) {
                        return '<span class="badge badge-light-success font-weight-bold">Collected</span>';
                    }
                    $recv = (int) ($row->received_qty ?? 0);
                    $orderQty = (int) $row->manufacture_qty;
                    if ($recv > 0 && $recv < $orderQty) {
                        return '<span class="badge badge-light-info font-weight-bold">Partial (' . $recv . '/' . $orderQty . ')</span>';
                    }

                    return '<span class="badge badge-light-warning font-weight-bold">Pending</span>';
                })
                ->addColumn('action', function ($row) {
                    $html = '<div class="mfg-actions">'
                        . '<a href="' . route('mypanel.manufactures.show', $row->id) . '" class="btn btn-sm btn-info" title="View"><i data-feather="eye"></i></a>';
                    if ($row->status >= 1) {
                        $html .= '<a href="' . route('mypanel.manufactures.print', $row->id) . '" target="_blank" class="btn btn-sm btn-mfg-print" title="Print"><i data-feather="printer"></i></a>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['invoice_no', 'manufacture_image', 'product', 'part_type', 'manufacture_qty', 'received_qty', 'total_price', 'collection_status', 'action'])
                ->with([
                    'summary' => [
                        'total_orders'     => (int) ($summaryAgg->total_orders ?? 0),
                        'pending_orders'   => (int) ($summaryAgg->pending_orders ?? 0),
                        'partial_orders'   => (int) ($summaryAgg->partial_orders ?? 0),
                        'collected_orders' => (int) ($summaryAgg->collected_orders ?? 0),
                    ],
                ])
                ->make(true);
        }

        $stats = (clone $baseQuery)
            ->select(
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(CASE WHEN collected_by IS NULL AND (received_qty IS NULL OR received_qty <= 0) THEN 1 ELSE 0 END) as pending_orders'),
                DB::raw('SUM(CASE WHEN collected_by IS NULL AND received_qty > 0 AND received_qty < manufacture_qty THEN 1 ELSE 0 END) as partial_orders'),
                DB::raw('SUM(CASE WHEN collected_by IS NOT NULL THEN 1 ELSE 0 END) as collected_orders')
            )
            ->first();

        $totalOrders = (int) ($stats->total_orders ?? 0);
        $pendingOrders = (int) ($stats->pending_orders ?? 0);
        $partialOrders = (int) ($stats->partial_orders ?? 0);
        $collectedOrders = (int) ($stats->collected_orders ?? 0);

        return view('mypanel.manufactures.dealer_orders', compact(
            'worker',
            'dealer',
            'dealerKey',
            'totalOrders',
            'pendingOrders',
            'partialOrders',
            'collectedOrders'
        ));
    }

    /**
     * Level 3: Single Manufacture Order details.
     */
    public function show($id)
    {
        $worker = Auth::guard('worker')->user();
        $order = Manufacture::with([
            'product.recipe',
            'items.product.recipe',
            'dealer',
            'collectedBy',
            'creator',
        ])->where('worker_id', $worker->id)->findOrFail($id);

        return view('mypanel.manufactures.show', compact('order', 'worker'));
    }

    public function print($id)
    {
        $worker = Auth::guard('worker')->user();
        $manufacture = Manufacture::with([
            'product.recipe',
            'items.product.recipe',
            'dealer',
            'worker',
        ])->where('worker_id', $worker->id)->findOrFail($id);

        if ($manufacture->status < 1) {
            return "<script>alert('This order must be confirmed before printing.'); window.close();</script>";
        }

        $setting = \App\Models\WebSetting::first();

        return view('admin.manufacture.print', compact('manufacture', 'setting'));
    }
}
