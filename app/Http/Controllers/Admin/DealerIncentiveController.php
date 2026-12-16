<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\DealerIncentive;
use App\Services\DealerIncentiveService;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Yajra\DataTables\Facades\DataTables;

class DealerIncentiveController extends Controller
{
    public function __construct(
        protected DealerIncentiveService $incentiveService
    ) {
        $this->middleware('can:dealer_incentive.list')->only(['index', 'preview']);
        $this->middleware('can:dealer_incentive.create')->only(['store']);
        $this->middleware('can:dealer_incentive.edit')->only(['approve', 'cancel']);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = DealerIncentive::with(['dealer', 'walletTransaction', 'creator', 'creditedByAdmin'])
                ->latest('id');

            if ($request->filled('incentive_no')) {
                $query->where('incentive_no', 'LIKE', '%' . trim((string) $request->incentive_no) . '%');
            }
            if ($request->filled('incentive_year')) {
                $query->where('incentive_year', (int) $request->incentive_year);
            }
            if ($request->filled('dealer_id')) {
                $query->where('dealer_id', (int) $request->dealer_id);
            }
            if ($request->filled('incentive_type')) {
                $query->where('incentive_type', $request->incentive_type);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            $canApprove = auth('admin')->user()->can('dealer_incentive.edit');

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('incentive_no', function (DealerIncentive $row) {
                    $dt = $row->created_at?->format('d M Y') ?? '-';
                    return '<strong>' . e($row->incentive_no) . '</strong><br><small class="text-muted">' . $dt . '</small>';
                })
                ->addColumn('dealer_info', function (DealerIncentive $row) {
                    $d = $row->dealer;
                    if (!$d) {
                        return '<span class="text-muted">Deleted Dealer</span>';
                    }
                    $shop = $d->shop_name ? '<br><small class="text-muted">' . e($d->shop_name) . '</small>' : '';
                    return '<strong>' . e($d->name) . '</strong>' . $shop;
                })
                ->editColumn('incentive_year', fn (DealerIncentive $row) => '<span class="badge badge-light-primary font-weight-bold">' . $row->incentive_year . '</span>')
                ->addColumn('buy_breakdown', function (DealerIncentive $row) {
                    return '<strong>৳' . number_format((float) $row->base_buy_amount, 2) . '</strong>'
                        . '<br><small class="text-muted">' . $row->eligible_orders_count . ' orders'
                        . ($row->returns_deducted > 0 ? ' | Ret: -৳' . number_format((float) $row->returns_deducted, 0) : '')
                        . '</small>';
                })
                ->addColumn('rule_label', function (DealerIncentive $row) {
                    if ($row->incentive_type === DealerIncentive::TYPE_PERCENTAGE) {
                        return '<span class="badge badge-light-info">' . rtrim(rtrim(number_format((float) $row->incentive_value, 2), '0'), '.') . '%</span>';
                    }
                    return '<span class="badge badge-light-secondary">Fixed ৳' . number_format((float) $row->incentive_value, 2) . '</span>';
                })
                ->editColumn('calculated_amount', fn (DealerIncentive $row) => '<strong class="text-success">৳' . number_format((float) $row->calculated_amount, 2) . '</strong>')
                ->addColumn('status_badge', function (DealerIncentive $row) {
                    if ($row->status === DealerIncentive::STATUS_CREDITED) {
                        $tx = $row->walletTransaction ? '<br><small class="text-muted">' . e($row->walletTransaction->transaction_no) . '</small>' : '';
                        return '<span class="badge badge-light-success">Credited</span>' . $tx;
                    }
                    if ($row->status === DealerIncentive::STATUS_CANCELLED) {
                        return '<span class="badge badge-light-danger">Cancelled</span>';
                    }
                    return '<span class="badge badge-light-warning">Pending Approval</span>';
                })
                ->addColumn('action', function (DealerIncentive $row) use ($canApprove) {
                    $btns = '<div class="d-inline-flex align-items-center text-nowrap" style="gap: 4px;">';
                    if ($row->status === DealerIncentive::STATUS_PENDING && $canApprove) {
                        $btns .= '<button type="button" class="btn btn-sm btn-success btn-approve-incentive" data-id="' . $row->id . '" data-no="' . e($row->incentive_no) . '" data-amount="৳' . number_format((float) $row->calculated_amount, 2) . '" title="Approve & Credit to Wallet">Approve &amp; Credit</button>';
                        $btns .= '<button type="button" class="btn btn-sm btn-outline-danger btn-cancel-incentive" data-id="' . $row->id . '" data-no="' . e($row->incentive_no) . '" title="Cancel Pending Incentive">Cancel</button>';
                    }
                    if ($row->dealer_id) {
                        $btns .= '<a href="' . route('admin.dealer-wallets.show', $row->dealer_id) . '" class="btn btn-sm btn-outline-info" title="View Dealer Wallet">Wallet</a>';
                    }
                    $btns .= '</div>';
                    return $btns;
                })
                ->rawColumns(['incentive_no', 'dealer_info', 'incentive_year', 'buy_breakdown', 'rule_label', 'calculated_amount', 'status_badge', 'action'])
                ->make(true);
        }

        $dealers = Dealer::orderBy('name')->get(['id', 'name', 'shop_name', 'phone', 'wallet_balance']);
        $currentYear = (int) date('Y');
        $years = range($currentYear, max(2023, $currentYear - 4));

        $stats = [
            'totalCreditedAmount' => (float) DealerIncentive::where('status', DealerIncentive::STATUS_CREDITED)->sum('calculated_amount'),
            'totalCreditedCount'  => DealerIncentive::where('status', DealerIncentive::STATUS_CREDITED)->count(),
            'pendingAmount'       => (float) DealerIncentive::where('status', DealerIncentive::STATUS_PENDING)->sum('calculated_amount'),
            'pendingCount'        => DealerIncentive::where('status', DealerIncentive::STATUS_PENDING)->count(),
            'thisYearCredited'    => (float) DealerIncentive::where('status', DealerIncentive::STATUS_CREDITED)->where('incentive_year', $currentYear)->sum('calculated_amount'),
            'dealersRewarded'     => DealerIncentive::where('status', DealerIncentive::STATUS_CREDITED)->distinct('dealer_id')->count('dealer_id'),
        ];

        return view('admin.dealer_incentive.index', compact('dealers', 'years', 'currentYear', 'stats'));
    }

    public function preview(Request $request)
    {
        $validated = $request->validate([
            'dealer_id' => 'required|integer|exists:dealers,id',
            'year'      => 'required|integer|min:2020|max:' . ((int) date('Y') + 1),
        ]);

        $data = $this->incentiveService->calculateYearlyEligibleBuyAmount(
            (int) $validated['dealer_id'],
            (int) $validated['year']
        );

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'dealer_id'       => 'required|integer|exists:dealers,id',
            'incentive_year'  => 'required|integer|min:2020|max:' . ((int) date('Y') + 1),
            'incentive_type'  => 'required|in:fixed,percentage',
            'incentive_value' => 'required|numeric|gt:0',
            'note'            => 'nullable|string|max:500',
        ]);

        try {
            $incentive = $this->incentiveService->createPendingIncentive(
                dealerId: (int) $validated['dealer_id'],
                year: (int) $validated['incentive_year'],
                type: $validated['incentive_type'],
                value: (float) $validated['incentive_value'],
                note: $validated['note'] ?? null,
                adminId: auth('admin')->id()
            );

            Toastr::success(
                "Incentive #{$incentive->incentive_no} (৳" . number_format((float) $incentive->calculated_amount, 2) . ") saved as Pending. Approve it to credit the dealer's wallet.",
                'Pending Incentive Created'
            );
            return redirect()->route('admin.dealer-incentives.index');
        } catch (InvalidArgumentException $e) {
            Toastr::error($e->getMessage(), 'Cannot Create Incentive');
            return back()->withInput();
        }
    }

    public function approve(string $id)
    {
        try {
            $result = $this->incentiveService->approveAndCredit((int) $id, auth('admin')->id());
            $inc = $result['incentive'];
            $settledCount = count($result['settled_orders']);
            $msg = "Incentive #{$inc->incentive_no} (৳" . number_format((float) $inc->calculated_amount, 2) . ") credited to {$inc->dealer?->name}'s wallet.";
            if ($settledCount > 0) {
                $msg .= " {$settledCount} delivered order(s) auto-settled via FIFO.";
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancel(Request $request, string $id)
    {
        $validated = $request->validate([
            'cancel_reason' => 'nullable|string|max:300',
        ]);

        try {
            $inc = $this->incentiveService->cancelPending(
                (int) $id,
                $validated['cancel_reason'] ?? null,
                auth('admin')->id()
            );

            return response()->json([
                'success' => true,
                'message' => "Pending incentive #{$inc->incentive_no} has been cancelled.",
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
