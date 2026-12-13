<?php

use App\Models\Product;

if (! function_exists('product_retail_price')) {
    /**
     * Resolve display/cart retail price for a product.
     * Manufacturer products use recipe calculation; others use selling_price.
     */
    function product_retail_price(?Product $product): float
    {
        if (! $product) {
            return 0.0;
        }

        return $product->resolveRetailPrice();
    }
}
