@extends('layouts.mypanel')
@section('title', 'Manufacture Order ' . $order->invoice_no)

@push('styles')
<style>
    .btn-zoom-img {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 6px;
        border-radius: 8px;
        cursor: zoom-in;
        line-height: 0;
        width: 100%;
    }
    .btn-zoom-img img {
        width: 100%;
        height: 180px;
        object-fit: contain;
        display: block;
        background: #fff;
    }
    .img-zoom-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.72);
        z-index: 2000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }
    .img-zoom-backdrop.open { display: flex; }
    .img-zoom-box {
        background: #fff;
        border-radius: 10px;
        max-width: min(920px, 94vw);
        max-height: 92vh;
        padding: 12px;
        text-align: center;
    }
    .img-zoom-box img {
        max-width: 100%;
        max-height: 78vh;
        object-fit: contain;
    }
    .img-zoom-box p { margin: 8px 0 0; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-12 mb-1 d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Order {{ $order->invoice_no }}</h4>
        <div>
            @if($order->status >= 1)
                <a href="{{ route('mypanel.manufactures.print', $order->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">Print</a>
            @endif
            <a href="{{ route('mypanel.manufactures.dealer.orders', ['dealerId' => (int) ($order->dealer_id ?? 0), 'invoice' => $invoiceKey]) }}" class="btn btn-outline-secondary btn-sm">Back to Invoice Orders</a>
        </div>
    </div>

    @if(!empty($bodyProgress) && !empty($bodyProgress['has_body_order']))
    <div class="col-12 mb-2">
        <div class="card border-0 shadow-sm mb-0" style="border-left: 4px solid {{ $bodyProgress['state'] === 'completed' ? '#28c76f' : '#00cfe8' }} !important;">
            <div class="card-body py-1 d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <div>
                    <span class="small text-muted text-uppercase font-weight-bold d-block">Body Part Dependency Status</span>
                    <div class="mt-25">
                        @foreach($bodyProgress['workers'] as $idx => $bw)
                            @if($idx > 0) &bull; @endif
                            <strong class="text-dark">{{ $bw['name'] }}</strong>
                            @if(!empty($bw['phone']))
                                <span class="text-muted">({{ $bw['phone'] }})</span>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="text-md-right">
                    @if($bodyProgress['state'] === 'completed')
                        <span class="badge badge-light-success font-weight-bolder" style="font-size: 0.9rem;">
                            Body Completed: {{ $bodyProgress['completed_qty'] }} / {{ $bodyProgress['total_qty'] }} pcs
                        </span>
                    @else
                        <span class="badge badge-light-info font-weight-bolder" style="font-size: 0.9rem;">
                            Body Partial Ready: {{ $bodyProgress['completed_qty'] }} / {{ $bodyProgress['total_qty'] }} pcs
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
    <div class="col-md-6 mb-2">
        <div class="card">
            <div class="card-header border-bottom"><h4 class="card-title mb-0">Order Info</h4></div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tr><th width="40%">Invoice</th><td>{{ $order->invoice_no }}</td></tr>
                    <tr><th>Date</th><td>{{ optional($order->created_at)->format('d M Y h:i A') }}</td></tr>
                    <tr><th>Dealer</th><td>{{ $order->dealer_name ?: optional($order->dealer)->name ?: '—' }}</td></tr>
                    <tr><th>Qty</th><td>{{ (int) $order->manufacture_qty }} pcs</td></tr>
                    <tr><th>Received</th><td>{{ (int) ($order->received_qty ?? 0) }} pcs</td></tr>
                    <tr><th>Grand Total</th><td><strong>৳ {{ number_format($order->grand_total, 2) }}</strong></td></tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            @if($order->collected_by)
                                <span class="badge badge-light-success">Collected</span>
                            @else
                                <span class="badge badge-light-warning">Pending</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-2">
        <div class="card">
            <div class="card-header border-bottom"><h4 class="card-title mb-0">Items</h4></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Part</th>
                            <th>Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($order->items as $item)
                            <tr>
                                <td>{{ optional($item->product)->name ?? 'N/A' }}</td>
                                <td>{{ ucfirst($item->part_type ?: 'N/A') }}</td>
                                <td>{{ $item->qty ?? $order->manufacture_qty }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">{{ optional($order->product)->name ?? 'N/A' }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 mb-2">
        <div class="card">
            <div class="card-header border-bottom"><h4 class="card-title mb-0">Product Images</h4></div>
            <div class="card-body">
                @php
                    $imageLines = $order->items->isNotEmpty()
                        ? $order->items
                        : collect([(object) ['product' => $order->product]]);
                @endphp
                @foreach($imageLines as $line)
                    @php
                        $prod = $line->product;
                        $recipe = $prod ? $prod->recipe : null;
                        $imgs = $recipe && !empty($recipe->manufacture_images) ? $recipe->manufacture_images : [];
                        $manufactureImage = !empty($imgs) && isset($imgs[0]) ? asset($imgs[0]) : asset('images/no-image.png');
                        $featureImage = ($prod && $prod->featured_image)
                            ? asset(config('imagepath.product') . $prod->featured_image)
                            : asset('images/no-image.png');
                        $prodName = $prod->name ?? 'Product';
                    @endphp
                    <div class="mb-2">
                        <h5 class="mb-1">{{ $prodName }}</h5>
                        <div class="row">
                            <div class="col-md-6 mb-1">
                                <div class="text-muted font-small-3 mb-50">Manufacture Image</div>
                                <button type="button" class="btn-zoom-img" data-img="{{ $manufactureImage }}" data-title="{{ $prodName }} — Manufacture">
                                    <img src="{{ $manufactureImage }}" alt="Manufacture image">
                                </button>
                            </div>
                            <div class="col-md-6 mb-1">
                                <div class="text-muted font-small-3 mb-50">Feature Image</div>
                                <button type="button" class="btn-zoom-img" data-img="{{ $featureImage }}" data-title="{{ $prodName }} — Feature">
                                    <img src="{{ $featureImage }}" alt="Feature image">
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div id="imgZoom" class="img-zoom-backdrop">
    <div class="img-zoom-box">
        <img id="imgZoomPhoto" src="" alt="">
        <p id="imgZoomTitle"></p>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-1" data-close-zoom>Close</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $(document).on('click', '.btn-zoom-img', function () {
        $('#imgZoomTitle').text($(this).data('title') || '');
        $('#imgZoomPhoto').attr('src', $(this).data('img'));
        $('#imgZoom').addClass('open');
    });
    $('#imgZoom').on('click', function (e) {
        if (e.target === this || $(e.target).is('[data-close-zoom]')) {
            $(this).removeClass('open');
        }
    });
});
</script>
@endpush
