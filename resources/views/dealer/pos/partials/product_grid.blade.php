@forelse($products as $product)
    <div class="col-pos-5 col-md-4 col-6 mb-2 px-1">
        <div class="card border text-center shadow-none product-card {{ $product->is_out_of_stock ? 'stock__out' : '' }}" 
             style="border-radius: 12px; transition: 0.3s; cursor:pointer; position: relative; height: 100%; overflow: hidden;"
             data-id="{{ $product->id }}" 
             data-title="{{ $product->name }}" 
             data-price="{{ $product->pos_price }}" 
             data-stock="{{ $product->is_manufacturer ? 999999 : $product->stock }}"
             data-image="{{ $product->featured_image ? asset(config('imagepath.product') . '/' . ltrim($product->featured_image, '/')) : '' }}"
             onclick="{{ $product->is_out_of_stock ? '' : 'addToCart(this)' }}">
             
            @if($product->is_out_of_stock)
                <div class="stock-out-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.55); z-index: 8; border-radius: 12px; pointer-events: none;"></div>
                <div class="corner-ribbon-wrap">
                    <span class="corner-ribbon">Stock Out</span>
                </div>
            @endif

            <div class="card-body p-0 d-flex flex-column justify-content-between">
                <div style="width: 100%; aspect-ratio: 1 / 1; padding: 1px; background:#f8f9fa; display:flex; flex-direction:column; align-items:center; justify-content:center; overflow:hidden;">
                    @if($product->featured_image)
                        <img src="{{ asset(config('imagepath.product') . '/' . ltrim($product->featured_image, '/')) }}" style="width: 100%; height: 100%; object-fit: contain; display: block;">
                    @else
                        <i data-feather="image" style="width: 28px; height: 28px; opacity:0.3" class="mb-25"></i>
                        <p class="mb-0 font-weight-bolder" style="font-size: 0.85rem; opacity:0.5">NO IMAGE</p>
                    @endif
                </div>
                <div class="d-flex flex-column justify-content-between flex-grow-1" style="padding: 8px 10px 10px;">
                    <h6 class="font-weight-bolder text-dark mb-25" style="font-size: 0.95rem; line-height: 1.3; min-height: 2.6em; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="{{ $product->name }}">{{ $product->name }}</h6>
                    <div class="d-flex justify-content-center align-items-center mt-50">
                        @if($product->pos_original_price && $product->pos_original_price > $product->pos_price)
                            <del class="text-muted mr-25" style="font-size: 0.65rem;">৳{{ $product->pos_original_price }}</del>
                        @endif
                        <span class="font-weight-bolder" style="font-size: 0.8rem; color: #0F172A;">৳{{ $product->pos_price }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12 text-center py-5">
        <h5 class="text-muted">No products found</h5>
    </div>
@endforelse
