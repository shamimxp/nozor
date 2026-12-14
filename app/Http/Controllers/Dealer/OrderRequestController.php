<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\OrderRequest;
use App\Services\OrderRequestService;
use Carbon\Carbon;

class OrderRequestController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = OrderRequest::has('items')->with(['items.product'])->where('dealer_id', auth('dealer')->id())->latest();

            return datatables()->of($query)
                ->addColumn('total_items', function ($row) {
                    return $row->items()->sum('requested_qty');
                })
                 ->addColumn('request_date', function ($row) {
                   return Carbon::parse($row->created_at)->format('d M Y h:i A');
                })
                ->addColumn('total_amount', function ($row) {
                    $pricing = app(OrderRequestService::class)->pricingForOrderRequest($row, 'requested', false);

                    return '<span class="font-weight-bolder text-dark">'.number_format($pricing['grand_total'], 2).' <small>Tk</small></span>';
                })
                ->addColumn('status', function ($row) {
                    $badge = $row->status == 'pending' ? 'badge-warning' : ($row->status == 'completed' ? 'badge-success' : 'badge-info');
                    return '<span class="badge badge-pill '.$badge.'">'.ucfirst(str_replace('_', ' ', $row->status)).'</span>';
                })
                ->addColumn('action', function ($row) {
                    $reqNo = $row->request_number ?? ('#' . $row->id);
                    $btn = '<div class="d-inline-flex align-items-center" style="gap: 4px;">';
                    $btn .= '<a href="'.route('dealer.order-requests.show', $row->id).'" class="btn btn-sm btn-info" title="View"><i data-feather="eye"></i></a>';
                    $btn .= '<button type="button" class="btn btn-sm btn-outline-primary view-order-history" data-order-id="'.$row->id.'" data-order-type="order_request" data-order-number="'.$reqNo.'" title="View History"><i data-feather="clock"></i></button>';
                    if($row->status == 'pending') {
                        $btn .= '<button type="button" class="btn btn-sm btn-danger" onclick="deleteRequest('.$row->id.')" title="Delete"><i data-feather="trash-2"></i></button>';
                    }
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['total_amount', 'status', 'action'])
                ->make(true);
        }

        return view('dealer.order-requests.index');
    }

    public function show($id, OrderRequestService $orderRequestService)
    {
        $orderRequest = OrderRequest::with(['items.product', 'dealer'])->where('dealer_id', auth('dealer')->id())->find($id);
        if (!$orderRequest || $orderRequest->items->count() === 0) {
            if ($orderRequest) {
                $orderRequest->delete();
            }
            return redirect()->route('dealer.order-requests.index')->with('warning', 'Order request has no items and was removed.');
        }

        $pricing = $orderRequestService->pricingForOrderRequest($orderRequest, 'requested', false);
        $lineByItemId = collect($pricing['lines'])->keyBy('order_request_item_id');

        return view('dealer.order-requests.show', compact('orderRequest', 'pricing', 'lineByItemId'));
    }

    public function destroy($id)
    {
        $orderRequest = OrderRequest::where('dealer_id', auth('dealer')->id())->where('status', 'pending')->findOrFail($id);
        $orderRequest->delete();
        return response()->json(['status' => 'success', 'message' => 'Order request deleted successfully.']);
    }
}
