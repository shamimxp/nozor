<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Admin\Concerns\AuthorizesAdminModule;
use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\DealerOrder;
use App\Models\DealerWalletTransaction;
use App\Services\DealerWalletService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DealerWalletController extends Controller
{
    use AuthorizesAdminModule;

    protected DealerWalletService $walletService;

    public function __construct(DealerWalletService $walletService)
    {
        $this->authorizeAdminModule('dealer_wallet', [
            'dealer_wallet.create' => ['deposit'],
        ]);
        $this->walletService = $walletService;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $dealers = Dealer::with(['orders'])->latest('id')->get();

            return DataTables::of($dealers)
                ->addIndexColumn()
                ->addColumn('dealer_info', function ($d) {
                    return '<div class="d-flex align-items-center" style="gap: 10px;">' .
                                $d->avatarHtml(42) .
                                '<div style="min-width: 0; line-height: 1.35;">' .
                                    '<div><strong class="text-dark font-weight-bolder">' . e($d->shop_name) . '</strong></div>' .
                                    '<div class="small text-dark font-weight-bold">' . e($d->name) . ' (' . e($d->phone) . ')</div>' .
                                '</div>' .
                            '</div>';
                })
                ->addColumn('wallet_balance', function ($d) {
                    $balance = (float) ($d->wallet_balance ?? 0.00);
                    if ($balance > 0) {
                        return '<span class="badge badge-light-success font-weight-bolder font-medium-1 px-1 py-50">৳ ' . number_format($balance, 2) . '</span>';
                    }
                    return '<span class="text-muted font-weight-bold">৳ 0.00</span>';
                })
                ->addColumn('total_orders', function ($d) {
                    $total = $d->orders->where('status', '!=', 'cancelled')->sum('grand_total');
                    $count = $d->orders->where('status', '!=', 'cancelled')->count();
                    return '<strong>৳ ' . number_format($total, 2) . '</strong><br><small class="text-muted">' . $count . ' orders</small>';
                })
                ->addColumn('total_paid', function ($d) {
                    $paid = $d->orders->where('status', '!=', 'cancelled')->sum('paid');
                    return '<span class="text-success font-weight-bold">৳ ' . number_format($paid, 2) . '</span>';
                })
                ->addColumn('total_due', function ($d) {
                    $deliveredDue = $d->orders->where('status', 'delivered')->sum('due');
                    $totalDue = $d->orders->where('status', '!=', 'cancelled')->sum('due');

                    $html = '<strong class="' . ($deliveredDue > 0 ? 'text-danger' : 'text-success') . '" style="font-size:14px;">৳ ' . number_format($deliveredDue, 2) . '</strong>';
                    if ($totalDue > $deliveredDue) {
                        $html .= '<br><small class="text-muted" title="Including pending/confirmed orders">Total: ৳ ' . number_format($totalDue, 2) . '</small>';
                    }
                    return $html;
                })
                ->addColumn('action', function ($d) {
                    $balance = (float) ($d->wallet_balance ?? 0.00);
                    $deliveredDue = (float) $d->orders->where('status', 'delivered')->sum('due');

                    $depositBtn = perm_html('dealer_wallet.create', '<button type="button" class="btn btn-primary addDepositBtn"
                            data-id="' . $d->id . '"
                            data-name="' . e($d->name) . '"
                            data-shop="' . e($d->shop_name) . '"
                            data-balance="' . $balance . '"
                            data-due="' . $deliveredDue . '"
                            title="Add Deposit to Wallet">
                            <i data-feather="plus-circle" class="mr-25"></i> Deposit
                        </button>');

                    $statementBtn = perm_html('dealer_wallet.show', '<a href="' . route('admin.dealer-wallets.show', $d->id) . '" class="btn btn-outline-info" title="View Statement / Ledger">
                            <i data-feather="file-text" class="mr-25"></i> Statement
                        </a>');

                    return '<div class="btn-group btn-group-sm" role="group">' . $depositBtn . $statementBtn . '</div>';
                })
                ->rawColumns(['dealer_info', 'wallet_balance', 'total_orders', 'total_paid', 'total_due', 'action'])
                ->make(true);
        }

        $allDealers = Dealer::with('orders')->get();
        $totalDealers = $allDealers->count();
        $totalWalletBalance = (float) $allDealers->sum('wallet_balance');
        $totalDeliveredDue = 0.0;
        $totalOrdersAmount = 0.0;

        foreach ($allDealers as $d) {
            $totalOrdersAmount += (float) $d->orders->where('status', '!=', 'cancelled')->sum('grand_total');
            $totalDeliveredDue += (float) $d->orders->where('status', 'delivered')->sum('due');
        }

        return view('admin.dealer_wallet.index', compact(
            'totalDealers',
            'totalWalletBalance',
            'totalOrdersAmount',
            'totalDeliveredDue'
        ));
    }

    public function show(Request $request, $id)
    {
        $dealer = Dealer::findOrFail($id);
        $summary = $this->walletService->getDealerSummary($dealer->id);

        if ($request->ajax()) {
            $query = DealerWalletTransaction::where('dealer_id', $dealer->id)
                ->with(['creator', 'dealerOrder', 'collection'])
                ->latest('id');

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('transaction_no', fn($r) => '<span class="font-weight-bolder text-primary">#' . e($r->transaction_no) . '</span>')
                ->addColumn('date', fn($r) => $r->created_at->format('d M, Y h:i A'))
                ->addColumn('type_badge', function ($r) {
                    if ($r->type === 'credit') {
                        return '<span class="badge badge-light-success font-weight-bold"><i data-feather="arrow-down-left" class="mr-25"></i> Credit (Deposit)</span>';
                    }
                    return '<span class="badge badge-light-danger font-weight-bold"><i data-feather="arrow-up-right" class="mr-25"></i> Debit (Order Pay)</span>';
                })
                ->addColumn('amount', function ($r) {
                    if ($r->type === 'credit') {
                        return '<span class="text-success font-weight-bolder">+ ৳ ' . number_format($r->amount, 2) . '</span>';
                    }
                    return '<span class="text-danger font-weight-bolder">- ৳ ' . number_format($r->amount, 2) . '</span>';
                })
                ->addColumn('balance', function ($r) {
                    return '<small class="text-muted">৳ ' . number_format($r->before_balance, 2) . ' → </small>' .
                           '<strong class="text-dark">৳ ' . number_format($r->after_balance, 2) . '</strong>';
                })
                ->addColumn('method', fn($r) => '<span class="badge badge-light-secondary">' . e($r->payment_method) . '</span>')
                ->addColumn('reference', function ($r) {
                    if ($r->dealerOrder) {
                        return '<a href="' . route('admin.dealer-order.show', $r->dealerOrder->id) . '" class="badge badge-light-primary" target="_blank">Order #' . e($r->dealerOrder->order_number) . '</a>';
                    }
                    return e($r->reference_no ?? '-');
                })
                ->addColumn('status_badge', function ($r) {
                    if ($r->collection) {
                        $st = $r->collection->status;
                        if ($st === 'accepted') {
                            return '<span class="badge badge-pill badge-light-success font-weight-bold"><i data-feather="check-circle" class="mr-25"></i> Accepted</span>';
                        } elseif ($st === 'pending') {
                            return '<span class="badge badge-pill badge-light-warning font-weight-bold"><i data-feather="clock" class="mr-25"></i> Pending</span>';
                        } elseif ($st === 'rejected') {
                            return '<span class="badge badge-pill badge-light-danger font-weight-bold"><i data-feather="x-circle" class="mr-25"></i> Rejected</span>';
                        }
                    }
                    if ($r->type === 'debit') {
                        return '<span class="badge badge-pill badge-light-info font-weight-bold"><i data-feather="check" class="mr-25"></i> Settled</span>';
                    }
                    return '<span class="badge badge-pill badge-light-success font-weight-bold"><i data-feather="check-circle" class="mr-25"></i> Accepted</span>';
                })
                ->addColumn('note', function ($r) {
                    $note = trim($r->note ?? '');
                    if (empty($note) || $note === '-') {
                        return '<span class="text-muted font-small-2">-</span>';
                    }

                    $escapedFullNote = e($note);
                    $escapedTxn = e($r->transaction_no ?? '-');
                    $escapedDate = e($r->created_at->format('d M, Y h:i A'));
                    $typeLabel = $r->type === 'credit' ? 'Credit (Deposit)' : 'Debit (Order Pay)';
                    $typeBadgeClass = $r->type === 'credit' ? 'badge-light-success' : 'badge-light-danger';

                    if (mb_strlen($note) <= 32) {
                        return '<span class="font-small-2 text-dark font-weight-500">' . $escapedFullNote . '</span>';
                    }

                    $shortNote = mb_substr($note, 0, 26) . '...';

                    return '<div class="d-flex align-items-center note-cell-wrapper" style="gap: 5px;">
                        <span class="font-small-2 text-dark font-weight-500 text-truncate" style="max-width: 140px;" title="' . $escapedFullNote . '">' . e($shortNote) . '</span>
                        <button type="button" class="btn btn-xs btn-outline-primary btn-show-note d-inline-flex align-items-center py-25 px-50"
                            style="border-radius: 4px; font-weight: 600; font-size: 11px; white-space: nowrap;"
                            data-txn="#' . $escapedTxn . '"
                            data-date="' . $escapedDate . '"
                            data-type="' . $typeLabel . '"
                            data-type-badge="' . $typeBadgeClass . '"
                            data-note="' . $escapedFullNote . '"
                            title="View Full Note">
                            <i data-feather="file-text" style="width: 11px; height: 11px; margin-right: 3px;"></i> View
                        </button>
                    </div>';
                })
                ->addColumn('receipt', function ($r) {
                    if ($r->type === 'credit' && $r->collection && $r->collection->status === 'accepted') {
                        return '<div class="d-inline-flex align-items-center" style="gap: 4px;">' .
                            '<a href="' . route('admin.collections.receipt', $r->collection->id) . '" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Money Receipt"><i data-feather="printer"></i></a>' .
                            '<a href="' . route('admin.collections.receipt-pdf', $r->collection->id) . '" class="btn btn-sm btn-outline-secondary" title="Download PDF Receipt"><i data-feather="download"></i></a>' .
                            '</div>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->rawColumns(['transaction_no', 'type_badge', 'amount', 'balance', 'method', 'reference', 'status_badge', 'note', 'receipt'])
                ->make(true);
        }

        return view('admin.dealer_wallet.show', compact('dealer', 'summary'));
    }

    public function deposit(Request $request, $id)
    {
        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Bank,bKash,Nagad,Rocket',
            'payment_date'   => 'required|date',
            'transaction_id' => 'nullable|string|max:191',
            'bank_name'      => 'nullable|string|max:191',
            'account_no'     => 'nullable|string|max:191',
            'note'           => 'nullable|string|max:1000',
        ]);

        try {
            $result = $this->walletService->deposit(
                (int) $id,
                (float) $request->amount,
                $request->payment_method,
                [
                    'status'         => 'accepted',
                    'payment_date'   => $request->payment_date,
                    'transaction_id' => $request->transaction_id,
                    'bank_name'      => $request->bank_name,
                    'account_no'     => $request->account_no,
                    'note'           => $request->note,
                    'created_by'     => auth('admin')->id(),
                ]
            );

            $settledCount = count($result['settled_orders'] ?? []);
            $msg = '৳ ' . number_format($request->amount, 2) . ' credited to dealer wallet.';
            if ($settledCount > 0) {
                $msg .= ' Automatically settled ' . $settledCount . ' delivered order(s) via FIFO!';
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
