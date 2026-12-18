<?php

namespace App\Http\Controllers\WorkerPanel;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\DealerOrder;
use App\Models\Manufacture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ManufactureOrderController extends Controller
{
    public const DIRECT_INVOICE_KEY = '__direct__';

    /**
     * Resolve normalized Dealer Invoice key for a Manufacture order.
     */
    private function resolveInvoiceKey(Manufacture $manufacture): string
    {
        $ref = trim((string) ($manufacture->reff_invoice ?? ''));

        if ($ref === '' && $manufacture->relationLoaded('items')) {
            foreach ($manufacture->items as $item) {
                $itemRef = trim((string) ($item->reff_invoice ?? ''));
                if ($itemRef !== '') {
                    $ref = $itemRef;
                    break;
                }
            }
        }

        $normalized = ltrim($ref, '#');

        return $normalized !== '' ? $normalized : self::DIRECT_INVOICE_KEY;
    }

    /**
     * Apply dealer invoice (reff_invoice) scope to a Manufacture query.
     */
    private function applyInvoiceFilter($query, string $invoiceKey): void
    {
        if ($invoiceKey === self::DIRECT_INVOICE_KEY) {
            $query->where(function ($q) {
                $q->whereNull('reff_invoice')->orWhereRaw("TRIM(reff_invoice) = ''");
            })->whereDoesntHave('items', function ($iq) {
                $iq->whereNotNull('reff_invoice')->whereRaw("TRIM(reff_invoice) != ''");
            });

            return;
        }

        $clean = ltrim(trim($invoiceKey), '#');
        $variants = array_values(array_unique(array_filter([$clean, '#' . $clean])));

        $query->where(function ($q) use ($variants) {
            $q->whereIn('reff_invoice', $variants)
                ->orWhereHas('items', function ($iq) use ($variants) {
                    $iq->whereIn('reff_invoice', $variants);
                });
        });
    }

    /**
     * Resolve normalized part type ('body', 'finishing', 'both', or '') for a Manufacture order.
     */
    private function resolvePartType(Manufacture $order): string
    {
        $firstItem = $order->relationLoaded('items') ? $order->items->first() : null;
        $raw = strtolower(trim((string) ($firstItem?->part_type ?? '')));

        if (in_array($raw, ['body', 'body part'], true)) {
            return 'body';
        }
        if (in_array($raw, ['finishing', 'finishing part'], true)) {
            return 'finishing';
        }
        if ($raw === 'both') {
            return 'both';
        }

        if ((float) $order->body_total > 0 && (float) $order->finishing_total > 0) {
            return 'both';
        }
        if ((float) $order->body_total > 0) {
            return 'body';
        }
        if ((float) $order->finishing_total > 0) {
            return 'finishing';
        }

        return '';
    }

    /**
     * Resolve primary product ID for a Manufacture order.
     */
    private function resolveProductId(Manufacture $order): int
    {
        $firstItem = $order->relationLoaded('items') ? $order->items->first() : null;

        return (int) ($firstItem?->product_id ?? $order->product_id ?? 0);
    }

    /**
     * Batch-resolve Body Part progress & unlock status for a collection of Manufacture orders (zero N+1).
     *
     * @param  iterable<Manufacture>  $orders
     * @return array<int, array<string, mixed>>
     */
    private function resolveBodyProgressMap(iterable $orders): array
    {
        $map = [];
        $finishingTargets = [];
        $refVariants = [];

        foreach ($orders as $order) {
            $part = $this->resolvePartType($order);
            $invKey = $this->resolveInvoiceKey($order);
            $productId = $this->resolveProductId($order);

            $map[$order->id] = [
                'is_finishing'   => $part === 'finishing',
                'has_body_order' => false,
                'workers'        => [],
                'total_qty'      => 0,
                'completed_qty'  => 0,
                'state'          => 'not_required', // waiting | partial | completed | not_required
                'unlocked'       => true,
            ];

            if ($part === 'finishing' && $invKey !== self::DIRECT_INVOICE_KEY && $productId > 0) {
                $finishingTargets[$order->id] = [
                    'invoice_key' => $invKey,
                    'product_id'  => $productId,
                ];
                $refVariants[$invKey] = true;
                $refVariants['#' . $invKey] = true;
            }
        }

        if (empty($finishingTargets)) {
            return $map;
        }

        $variantsList = array_keys($refVariants);

        $bodyCandidates = Manufacture::with([
            'worker:id,name,phone',
            'items:id,manufacture_id,product_id,part_type,reff_invoice,qty,received_qty',
        ])
            ->where(function ($q) use ($variantsList) {
                $q->whereIn('reff_invoice', $variantsList)
                    ->orWhereHas('items', fn ($iq) => $iq->whereIn('reff_invoice', $variantsList));
            })
            ->where(function ($sq) {
                $sq->whereHas('items', fn ($iq) => $iq->whereIn('part_type', ['body', 'body part', 'Body', 'Body Part']))
                    ->orWhere(fn ($fb) => $fb->where('body_total', '>', 0)->where('finishing_total', '<=', 0));
            })
            ->get();

        // Index body orders by "invoiceKey|productId"
        $bodyIndex = [];
        foreach ($bodyCandidates as $bodyOrder) {
            if ($this->resolvePartType($bodyOrder) !== 'body') {
                continue;
            }
            $bInvKey = $this->resolveInvoiceKey($bodyOrder);
            $bProductId = $this->resolveProductId($bodyOrder);
            if ($bInvKey === self::DIRECT_INVOICE_KEY || $bProductId <= 0) {
                continue;
            }
            $bodyIndex[$bInvKey . '|' . $bProductId][] = $bodyOrder;
        }

        foreach ($finishingTargets as $orderId => $target) {
            $lookupKey = $target['invoice_key'] . '|' . $target['product_id'];
            $matchedBodies = $bodyIndex[$lookupKey] ?? [];

            // Exclude self just in case
            $matchedBodies = array_values(array_filter($matchedBodies, fn ($b) => (int) $b->id !== (int) $orderId));
            if (empty($matchedBodies)) {
                continue;
            }

            $workers = [];
            $seenWorkers = [];
            $totalQty = 0;
            $completedQty = 0;

            foreach ($matchedBodies as $b) {
                $qty = (int) $b->manufacture_qty;
                // Legacy/full-collect orders may have collected_by set while received_qty is 0
                $done = $b->collected_by !== null
                    ? $qty
                    : min($qty, max(0, (int) ($b->received_qty ?? 0)));

                $totalQty += $qty;
                $completedQty += $done;

                $wId = (int) ($b->worker_id ?? 0);
                if (!isset($seenWorkers[$wId])) {
                    $seenWorkers[$wId] = true;
                    $workers[] = [
                        'name'  => $b->worker?->name ?? 'Unassigned Worker',
                        'phone' => $b->worker?->phone ?? '',
                    ];
                }
            }

            if ($completedQty <= 0) {
                $state = 'waiting';
            } elseif ($completedQty < $totalQty) {
                $state = 'partial';
            } else {
                $state = 'completed';
            }

            $map[$orderId] = [
                'is_finishing'   => true,
                'has_body_order' => true,
                'workers'        => $workers,
                'total_qty'      => $totalQty,
                'completed_qty'  => $completedQty,
                'state'          => $state,
                'unlocked'       => $state !== 'waiting',
            ];
        }

        return $map;
    }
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
     * Level 2: Dealer Invoice list (only invoices that have at least one manufacture order assigned to this worker).
     */
    public function dealerInvoices(Request $request, $dealerId)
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
            $filteredQuery = clone $baseQuery;
            if ($request->filled('start_date')) {
                $filteredQuery->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $filteredQuery->whereDate('created_at', '<=', $request->end_date);
            }

            $manufactures = $filteredQuery
                ->with(['items:id,manufacture_id,reff_invoice'])
                ->select([
                    'id',
                    'invoice_no',
                    'reff_invoice',
                    'dealer_id',
                    'manufacture_qty',
                    'received_qty',
                    'grand_total',
                    'collected_by',
                    'created_at',
                ])
                ->get();

            $groups = [];
            foreach ($manufactures as $mfg) {
                $invKey = $this->resolveInvoiceKey($mfg);

                if (!isset($groups[$invKey])) {
                    $groups[$invKey] = [
                        'invoice_key'        => $invKey,
                        'is_direct'          => $invKey === self::DIRECT_INVOICE_KEY,
                        'total_orders'       => 0,
                        'pending_orders'     => 0,
                        'partial_orders'     => 0,
                        'collected_orders'   => 0,
                        'total_qty'          => 0,
                        'total_received_qty' => 0,
                        'total_amount'       => 0.0,
                        'latest_order_at'    => $mfg->created_at,
                        'mfg_invoices'       => [],
                    ];
                }

                $groups[$invKey]['total_orders']++;
                $recv = (int) ($mfg->received_qty ?? 0);
                $qty = (int) $mfg->manufacture_qty;

                if ($mfg->collected_by !== null) {
                    $groups[$invKey]['collected_orders']++;
                } elseif ($recv > 0 && $recv < $qty) {
                    $groups[$invKey]['partial_orders']++;
                } elseif ($recv <= 0) {
                    $groups[$invKey]['pending_orders']++;
                }

                $groups[$invKey]['total_qty'] += $qty;
                $groups[$invKey]['total_received_qty'] += $recv;
                $groups[$invKey]['total_amount'] += (float) $mfg->grand_total;
                if (!empty($mfg->invoice_no)) {
                    $groups[$invKey]['mfg_invoices'][] = $mfg->invoice_no;
                }
                if ($mfg->created_at && (!$groups[$invKey]['latest_order_at'] || $mfg->created_at->gt($groups[$invKey]['latest_order_at']))) {
                    $groups[$invKey]['latest_order_at'] = $mfg->created_at;
                }
            }

            $nonDirectKeys = collect(array_keys($groups))
                ->filter(fn ($k) => $k !== self::DIRECT_INVOICE_KEY)
                ->values()
                ->all();

            $dealerOrdersMap = collect();
            if (!empty($nonDirectKeys)) {
                $variants = [];
                foreach ($nonDirectKeys as $k) {
                    $variants[] = $k;
                    $variants[] = '#' . $k;
                }
                $dealerOrdersMap = DealerOrder::whereIn('order_number', array_values(array_unique($variants)))
                    ->get()
                    ->keyBy(fn ($o) => ltrim(trim((string) $o->order_number), '#'));
            }

            $statusFilter = trim((string) $request->input('status', ''));
            $search = mb_strtolower(trim((string) ($request->input('search_text') ?: $request->input('search.value', ''))));

            $rows = collect(array_values($groups))->map(function ($item) use ($dealerOrdersMap) {
                /** @var DealerOrder|null $dealerOrder */
                $dealerOrder = !$item['is_direct'] ? $dealerOrdersMap->get($item['invoice_key']) : null;
                $item['dealer_order'] = $dealerOrder;
                $item['invoice_label'] = $item['is_direct']
                    ? 'Direct / Without Invoice'
                    : ($dealerOrder?->order_number ?? $item['invoice_key']);
                $item['order_date'] = $dealerOrder?->order_date
                    ? $dealerOrder->order_date->format('d M Y')
                    : ($item['latest_order_at'] ? $item['latest_order_at']->format('d M Y') : 'N/A');
                $item['order_status'] = $dealerOrder?->status ?? null;

                return $item;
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
                    $haystack = mb_strtolower(
                        $item['invoice_label'] . ' ' . $item['invoice_key'] . ' ' . implode(' ', $item['mfg_invoices'])
                    );
                    if (!str_contains($haystack, $search)) {
                        return false;
                    }
                }

                return true;
            })->sort(function ($a, $b) {
                // Keep direct/without-invoice at the bottom when counts tie, prioritize pending & latest
                if ($a['is_direct'] !== $b['is_direct']) {
                    return $a['is_direct'] ? 1 : -1;
                }
                if ($a['pending_orders'] !== $b['pending_orders']) {
                    return $b['pending_orders'] <=> $a['pending_orders'];
                }
                if ($a['partial_orders'] !== $b['partial_orders']) {
                    return $b['partial_orders'] <=> $a['partial_orders'];
                }
                $tsA = $a['latest_order_at'] ? $a['latest_order_at']->getTimestamp() : 0;
                $tsB = $b['latest_order_at'] ? $b['latest_order_at']->getTimestamp() : 0;

                return $tsB <=> $tsA;
            })->values();

            $summary = [
                'invoices_count'   => $rows->count(),
                'total_orders'     => $rows->sum('total_orders'),
                'pending_orders'   => $rows->sum('pending_orders'),
                'partial_orders'   => $rows->sum('partial_orders'),
                'collected_orders' => $rows->sum('collected_orders'),
            ];

            return DataTables::of($rows)
                ->addIndexColumn()
                ->addColumn('invoice_info', function ($row) {
                    if ($row['is_direct']) {
                        return '<div>'
                            . '<span class="badge badge-light-secondary font-weight-bolder">Direct / Without Invoice</span>'
                            . '<div class="text-muted small mt-25">Assigned without dealer invoice reference</div>'
                            . '</div>';
                    }

                    $statusBadge = '';
                    if (!empty($row['order_status'])) {
                        $statusMap = [
                            'pending'    => 'badge-light-warning',
                            'approved'   => 'badge-light-info',
                            'processing' => 'badge-light-primary',
                            'completed'  => 'badge-light-success',
                            'delivered'  => 'badge-light-success',
                            'cancelled'  => 'badge-light-danger',
                        ];
                        $stKey = strtolower((string) $row['order_status']);
                        $stClass = $statusMap[$stKey] ?? 'badge-light-secondary';
                        $statusBadge = ' <span class="badge ' . $stClass . ' font-weight-bold ml-25">' . e(ucfirst($stKey)) . '</span>';
                    }

                    return '<div>'
                        . '<span class="badge badge-light-primary font-weight-bolder" style="font-size: 0.9rem;">' . e($row['invoice_label']) . '</span>'
                        . $statusBadge
                        . '</div>';
                })
                ->addColumn('order_date', fn ($row) => '<span class="text-nowrap">' . e($row['order_date']) . '</span>')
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
                ->addColumn('action', function ($row) use ($dealerKey) {
                    $url = route('mypanel.manufactures.dealer.orders', [
                        'dealerId' => $dealerKey,
                        'invoice'  => $row['invoice_key'],
                    ]);

                    return '<a href="' . e($url) . '" class="btn btn-sm btn-primary text-nowrap">'
                        . '<i data-feather="eye" style="width:14px;height:14px;" class="mr-25"></i> Details'
                        . '</a>';
                })
                ->rawColumns(['invoice_info', 'order_date', 'total_orders_badge', 'pending_badge', 'partial_badge', 'collected_badge', 'qty_summary', 'total_amount_formatted', 'action'])
                ->with(['summary' => $summary])
                ->make(true);
        }

        $allForDealer = (clone $baseQuery)
            ->with(['items:id,manufacture_id,reff_invoice'])
            ->select(['id', 'reff_invoice', 'manufacture_qty', 'received_qty', 'collected_by'])
            ->get();

        $invoiceKeys = [];
        $totalOrders = 0;
        $pendingOrders = 0;
        $partialOrders = 0;
        $collectedOrders = 0;

        foreach ($allForDealer as $mfg) {
            $invoiceKeys[$this->resolveInvoiceKey($mfg)] = true;
            $totalOrders++;
            $recv = (int) ($mfg->received_qty ?? 0);
            $qty = (int) $mfg->manufacture_qty;

            if ($mfg->collected_by !== null) {
                $collectedOrders++;
            } elseif ($recv > 0 && $recv < $qty) {
                $partialOrders++;
            } elseif ($recv <= 0) {
                $pendingOrders++;
            }
        }

        $invoicesCount = count($invoiceKeys);

        return view('mypanel.manufactures.dealer_invoices', compact(
            'worker',
            'dealer',
            'dealerKey',
            'invoicesCount',
            'totalOrders',
            'pendingOrders',
            'partialOrders',
            'collectedOrders'
        ));
    }

    /**
     * Level 3: All Manufacture Orders assigned to this worker for a specific dealer (and selected dealer invoice).
     */
    public function dealerOrders(Request $request, $dealerId)
    {
        $worker = Auth::guard('worker')->user();
        $dealerKey = (int) $dealerId;
        $dealer = $dealerKey > 0 ? Dealer::findOrFail($dealerKey) : null;

        $rawInvoice = trim((string) $request->query('invoice', ''));
        $invoiceKey = $rawInvoice === ''
            ? ''
            : ($rawInvoice === self::DIRECT_INVOICE_KEY ? self::DIRECT_INVOICE_KEY : ltrim($rawInvoice, '#'));
        $isDirectInvoice = $invoiceKey === self::DIRECT_INVOICE_KEY;

        $dealerOrder = null;
        if ($invoiceKey !== '' && !$isDirectInvoice) {
            $variants = array_values(array_unique([$invoiceKey, '#' . $invoiceKey]));
            $dealerOrder = DealerOrder::whereIn('order_number', $variants)->first();
        }

        $baseQuery = Manufacture::where('worker_id', $worker->id);
        if ($dealerKey === 0) {
            $baseQuery->whereNull('dealer_id');
        } else {
            $baseQuery->where('dealer_id', $dealerKey);
        }

        if ($invoiceKey !== '') {
            $this->applyInvoiceFilter($baseQuery, $invoiceKey);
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

            $orderCollection = $orders->latest('id')->get();
            $bodyProgressMap = $this->resolveBodyProgressMap($orderCollection);

            return DataTables::of($orderCollection)
                ->addIndexColumn()
                ->addColumn('date', fn ($row) => $row->created_at ? $row->created_at->format('d M Y') : 'N/A')
                ->addColumn('invoice_no', function ($row) use ($bodyProgressMap) {
                    $bp = $bodyProgressMap[$row->id] ?? null;
                    if ($bp && !$bp['unlocked']) {
                        return '<span class="badge badge-light-secondary font-weight-bolder" title="Locked until Body Part has partial or full completion">'
                            . '<i data-feather="lock" style="width:11px;height:11px;" class="mr-25"></i>' . e($row->invoice_no)
                            . '</span>';
                    }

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
                ->addColumn('body_status', function ($row) use ($bodyProgressMap) {
                    $bp = $bodyProgressMap[$row->id] ?? null;
                    if (!$bp || !$bp['is_finishing']) {
                        $part = $this->resolvePartType($row);
                        $qty = (int) $row->manufacture_qty;
                        $done = $row->collected_by !== null
                            ? $qty
                            : min($qty, max(0, (int) ($row->received_qty ?? 0)));
                        $pct = $qty > 0 ? min(100, (int) round(($done / $qty) * 100)) : 0;
                        $ratio = $done . ' / ' . $qty . ' pcs';
                        $label = $part === 'both' ? 'Body + Finishing (Own Work)' : 'Body Part (Own Work)';

                        if ($done >= $qty && $qty > 0) {
                            $boxClass = 'body-status-completed';
                            $barColor = '#28c76f';
                            $badge = '<span class="badge badge-success font-weight-bold">Completed &bull; ' . $ratio . '</span>';
                        } elseif ($done > 0) {
                            $boxClass = 'body-status-partial';
                            $barColor = '#00cfe8';
                            $badge = '<span class="badge badge-info font-weight-bold">Partial &bull; ' . $ratio . '</span>';
                        } else {
                            $boxClass = 'body-status-waiting';
                            $barColor = '#ea5455';
                            $badge = '<span class="badge badge-warning font-weight-bold">Pending &bull; ' . $ratio . '</span>';
                        }

                        return '<div class="body-status-box ' . $boxClass . '">'
                            . '<div class="body-status-label">' . $label . '</div>'
                            . '<div class="body-progress-track"><div class="body-progress-fill" style="width:' . $pct . '%; background:' . $barColor . ';"></div></div>'
                            . '<div class="mt-25">' . $badge . '</div>'
                            . '</div>';
                    }
                    if (!$bp['has_body_order']) {
                        return '<div class="body-status-box body-status-direct">'
                            . '<span class="badge badge-light-secondary font-weight-bold">Direct Finishing</span>'
                            . '<div class="small text-muted mt-25">No Body dependency &bull; Ready</div>'
                            . '</div>';
                    }

                    $workerLines = [];
                    foreach ($bp['workers'] as $w) {
                        $phoneHtml = !empty($w['phone'])
                            ? '<div class="body-worker-phone"><i data-feather="phone" style="width:11px;height:11px;"></i> <a href="tel:' . e($w['phone']) . '" class="text-muted">' . e($w['phone']) . '</a></div>'
                            : '';
                        $workerLines[] = '<div class="body-worker-name"><i data-feather="user" style="width:12px;height:12px;"></i> <strong>' . e($w['name']) . '</strong></div>' . $phoneHtml;
                    }

                    $done = (int) $bp['completed_qty'];
                    $total = max(1, (int) $bp['total_qty']);
                    $pct = min(100, (int) round(($done / $total) * 100));
                    $ratio = $done . ' / ' . (int) $bp['total_qty'] . ' pcs';

                    if ($bp['state'] === 'waiting') {
                        $boxClass = 'body-status-waiting';
                        $barColor = '#ea5455';
                        $badge = '<span class="badge badge-danger font-weight-bold">Waiting &bull; ' . $ratio . '</span>';
                    } elseif ($bp['state'] === 'partial') {
                        $boxClass = 'body-status-partial';
                        $barColor = '#00cfe8';
                        $badge = '<span class="badge badge-info font-weight-bold">Partial Ready &bull; ' . $ratio . '</span>';
                    } else {
                        $boxClass = 'body-status-completed';
                        $barColor = '#28c76f';
                        $badge = '<span class="badge badge-success font-weight-bold">Completed &bull; ' . $ratio . '</span>';
                    }

                    return '<div class="body-status-box ' . $boxClass . '">'
                        . '<div class="body-status-label">Body Worker</div>'
                        . implode('', $workerLines)
                        . '<div class="body-progress-track"><div class="body-progress-fill" style="width:' . $pct . '%; background:' . $barColor . ';"></div></div>'
                        . '<div class="mt-25">' . $badge . '</div>'
                        . '</div>';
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
                ->addColumn('action', function ($row) use ($bodyProgressMap) {
                    $bp = $bodyProgressMap[$row->id] ?? null;
                    if ($bp && !$bp['unlocked']) {
                        return '<div class="mfg-actions">'
                            . '<button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Locked: Waiting for Body Part completion (0/' . $bp['total_qty'] . ')">'
                            . '<i data-feather="lock" style="width:13px;height:13px;" class="mr-25"></i> Locked'
                            . '</button>'
                            . '</div>';
                    }

                    $html = '<div class="mfg-actions">'
                        . '<a href="' . route('mypanel.manufactures.show', $row->id) . '" class="btn btn-sm btn-info" title="View"><i data-feather="eye"></i></a>';
                    if ($row->status >= 1) {
                        $html .= '<a href="' . route('mypanel.manufactures.print', $row->id) . '" target="_blank" class="btn btn-sm btn-mfg-print" title="Print"><i data-feather="printer"></i></a>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['invoice_no', 'manufacture_image', 'product', 'part_type', 'body_status', 'manufacture_qty', 'received_qty', 'total_price', 'collection_status', 'action'])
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
            'invoiceKey',
            'isDirectInvoice',
            'dealerOrder',
            'totalOrders',
            'pendingOrders',
            'partialOrders',
            'collectedOrders'
        ));
    }

    /**
     * Level 4: Single Manufacture Order details.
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

        $invoiceKey = $this->resolveInvoiceKey($order);
        $bodyProgress = $this->resolveBodyProgressMap([$order])[$order->id] ?? null;

        if ($bodyProgress && !$bodyProgress['unlocked']) {
            $workerNames = collect($bodyProgress['workers'])->pluck('name')->implode(', ');
            $msg = "This Finishing Order is locked until Body Part ({$workerNames}) has at least partial completion (currently 0/{$bodyProgress['total_qty']} pcs).";

            return redirect()
                ->route('mypanel.manufactures.dealer.orders', [
                    'dealerId' => (int) ($order->dealer_id ?? 0),
                    'invoice'  => $invoiceKey,
                ])
                ->with('error', $msg);
        }

        return view('mypanel.manufactures.show', compact('order', 'worker', 'invoiceKey', 'bodyProgress'));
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

        $bodyProgress = $this->resolveBodyProgressMap([$manufacture])[$manufacture->id] ?? null;
        if ($bodyProgress && !$bodyProgress['unlocked']) {
            $workerNames = e(collect($bodyProgress['workers'])->pluck('name')->implode(', '));
            $total = (int) $bodyProgress['total_qty'];

            return "<script>alert('Locked: Body Part ({$workerNames}) is still 0/{$total} pcs completed. Printing will unlock once Body Part has partial or full completion.'); window.close();</script>";
        }

        $setting = \App\Models\WebSetting::first();

        return view('admin.manufacture.print', compact('manufacture', 'setting'));
    }
}
