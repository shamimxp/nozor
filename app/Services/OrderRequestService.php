<?php

namespace App\Services;

use App\Models\OrderRequest;
use App\Models\OrderRequestItem;
use App\Models\DealerOrder;
use App\Models\DealerOrderItem;
use App\Models\DraftOrder;
use App\Models\DraftOrderItem;
use App\Models\Product;
use App\Services\OrderActivityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderRequestService
{
    /**
     * Create a new order request from POS (Dealer).
     */
    public function createOrderRequest($dealerId, $items, $note = null)
    {
        return DB::transaction(function () use ($dealerId, $items, $note) {
            $orderRequest = OrderRequest::create([
                'request_number' => OrderRequest::generateRequestNumber(),
                'dealer_id' => $dealerId,
                'status'    => 'pending',
                'note'      => $note,
            ]);

            foreach ($items as $item) {
                OrderRequestItem::create([
                    'order_request_id' => $orderRequest->id,
                    'product_id'       => $item['product_id'],
                    'requested_qty'    => $item['requested_qty'],
                    'confirmed_qty'    => 0,
                ]);
            }

            // Log Order Request Creation
            OrderActivityService::logCreated(
                order: $orderRequest,
                remarks: $note,
                properties: ['items_count' => count($items)]
            );

            return $orderRequest;
        });
    }

    /**
     * Confirm parts or all of an order request.
     */
    public function confirmOrderRequest($orderRequestId, $confirmedItems, $orderNote = null,$admin_note = null)
    {
        return DB::transaction(function () use ($orderRequestId, $confirmedItems, $orderNote,$admin_note) {
            $orderRequest = OrderRequest::with('items.product')->findOrFail($orderRequestId);
            
            $priceCalculator = app(\App\Services\ProductPriceCalculator::class);
            
            $subTotal = 0;
            $orderItemsData = [];
            
            foreach ($confirmedItems as $itemData) {
                $confirmQty = $itemData['confirm_qty'];
                $itemId = $itemData['order_request_item_id'];
                
                if ($confirmQty <= 0) {
                    continue;
                }

                $requestItem = $orderRequest->items->firstWhere('id', $itemId);
                if (!$requestItem) {
                    continue;
                }
                
                // Validation: confirm_qty <= pending_qty
                $pendingQty = $requestItem->requested_qty - $requestItem->confirmed_qty;
                if ($confirmQty > $pendingQty) {
                    throw new \Exception("Confirm quantity for product ID {$requestItem->product_id} exceeds pending quantity.");
                }

                $unitPrice = 0;
                if ($requestItem->product) {
                    if ($requestItem->product->is_manufacturer == 1) {
                        try {
                            $priceData = $priceCalculator->calculate($requestItem->product_id, $orderRequest->dealer_id);
                            $unitPrice = $priceData['dealer_price'];
                        } catch (\Exception $e) { $unitPrice = 0; }
                    } else {
                        $unitPrice = $requestItem->product->selling_price ?? 0;
                    }
                }
                
                $itemTotal = $unitPrice * $confirmQty;
                $subTotal += $itemTotal;
                
                $orderItemsData[] = [
                    'request_item' => $requestItem,
                    'confirm_qty'  => $confirmQty,
                    'unit_price'   => $unitPrice,
                    'item_total'   => $itemTotal,
                ];
            }

            if (empty($orderItemsData)) {
                throw new \Exception("No items selected for confirmation.");
            }

            // Validate non-manufacture stock availability
            $stockService = app(\App\Services\StockService::class);
            $itemsToCheck = collect($orderItemsData)->map(fn($d) => [
                'product_id' => $d['request_item']->product_id,
                'qty' => $d['confirm_qty']
            ])->toArray();
            $stockErrors = $stockService->validateAvailability($itemsToCheck);
            if (!empty($stockErrors)) {
                throw new \Exception(implode(' ', $stockErrors));
            }
            
            $promoCalc = app(\App\Services\PromotionalDiscountService::class)->calculateForItems(
                collect($orderItemsData)->map(fn ($d) => [
                    'product_id' => $d['request_item']->product_id,
                    'qty' => $d['confirm_qty'],
                    'price' => $d['unit_price'],
                ])->all(),
                now()
            );
            $promotionalDiscount = (float) $promoCalc['total'];
            $grandTotal = max(0, $subTotal - $promotionalDiscount);

            // Create a new Order
            $order = DealerOrder::create([
                'order_number'    => DealerOrder::generateOrderNumber(),
                'order_date'      => now(),
                'dealer_id'       => $orderRequest->dealer_id,
                'sub_total'       => $subTotal,
                'discount'        => 0,
                'promotional_discount' => $promotionalDiscount,
                'carrying_charge' => 0,
                'grand_total'     => $grandTotal,
                'paid'            => 0,
                'due'             => $grandTotal,
                'note'            => $orderNote,
                'admin_notes'     => $admin_note,
                'request_date'    => $orderRequest->created_at,
                'creator_id'      => auth()->id(), // admin id
                'status'          => 'confirm',
            ]);

            foreach ($orderItemsData as $index => $data) {
                $requestItem = $data['request_item'];
                $confirmQty  = $data['confirm_qty'];
                
                // 2. Insert into dealer_order_items
                DealerOrderItem::create([
                    'dealer_order_id' => $order->id,
                    'product_id'      => $requestItem->product_id,
                    'qty'             => $confirmQty,
                    'price'           => $data['unit_price'],
                    'total'           => $data['item_total'],
                    'promotional_discount' => (float) ($promoCalc['lines'][$index]['discount'] ?? 0),
                ]);

                // Deduct stock for confirmed order
                $stockService->recordOut(
                    $requestItem->product_id,
                    $confirmQty,
                    'dealer_order',
                    $order->id,
                    $order->order_number,
                    "Order Request confirmed to Dealer Order: {$order->order_number}",
                    auth()->id(),
                    false
                );

                // 3. Update confirmed_qty
                $requestItem->confirmed_qty += $confirmQty;
                $requestItem->save();

                // 4. If fully confirmed, delete item
                if (($requestItem->requested_qty - $requestItem->confirmed_qty) <= 0 || $requestItem->requested_qty <= 0) {
                    $requestItem->delete();
                }
            }

            // 5. Check if all items are deleted or no pending items remain
            $remainingItemsCount = OrderRequestItem::where('order_request_id', $orderRequest->id)
                ->whereRaw('requested_qty > confirmed_qty')
                ->count();
            
            if ($remainingItemsCount == 0) {
                // Delete any remaining 0-pending items and the order request
                OrderRequestItem::where('order_request_id', $orderRequest->id)->delete();
                $orderRequest->delete();
            } else {
                // 6. Update order_request status
                $previousStatus = $orderRequest->status;
                $orderRequest->status = 'partially_confirmed';
                $orderRequest->save();

                OrderActivityService::logStatusChange(
                    order: $orderRequest,
                    fromStatus: $previousStatus,
                    toStatus: 'partially_confirmed',
                    remarks: "Items confirmed into Dealer Order #{$order->order_number}."
                );
            }

            // Log Dealer Order Creation
            OrderActivityService::logCreated(
                order: $order,
                remarks: $orderNote ?: $admin_note,
                properties: [
                    'source_request' => $orderRequest->request_number ?? ('#' . $orderRequest->id),
                    'grand_total'    => (float)$order->grand_total,
                    'items_count'    => count($orderItemsData),
                ]
            );

            return $order;
        });
    }

    /**
     * Create a Draft Order from an Order Request.
     */
    public function createDraftOrder($orderRequestId, $selectedItems, $orderNote = null, $adminNote = null)
    {
        return DB::transaction(function () use ($orderRequestId, $selectedItems, $orderNote, $adminNote) {
            $orderRequest = OrderRequest::with('items.product')->findOrFail($orderRequestId);
            $priceCalculator = app(\App\Services\ProductPriceCalculator::class);

            $subTotal = 0;
            $draftItemsData = [];

            foreach ($selectedItems as $itemData) {
                $draftQty = (int) ($itemData['confirm_qty'] ?? $itemData['qty'] ?? 0);
                $itemId   = $itemData['order_request_item_id'];

                if ($draftQty <= 0) {
                    continue;
                }

                $requestItem = $orderRequest->items->firstWhere('id', $itemId);
                if (!$requestItem) {
                    continue;
                }

                $pendingQty = $requestItem->requested_qty - $requestItem->confirmed_qty;
                if ($draftQty > $pendingQty) {
                    throw new \Exception("Draft quantity for product ID {$requestItem->product_id} exceeds available quantity.");
                }

                $unitPrice = 0;
                if ($requestItem->product) {
                    if ($requestItem->product->is_manufacturer == 1) {
                        try {
                            $priceData = $priceCalculator->calculate($requestItem->product_id, $orderRequest->dealer_id);
                            $unitPrice = $priceData['dealer_price'];
                        } catch (\Exception $e) { $unitPrice = 0; }
                    } else {
                        $unitPrice = $requestItem->product->selling_price ?? 0;
                    }
                }

                $itemTotal = $unitPrice * $draftQty;
                $subTotal += $itemTotal;

                $draftItemsData[] = [
                    'request_item' => $requestItem,
                    'draft_qty'    => $draftQty,
                    'unit_price'   => $unitPrice,
                    'item_total'   => $itemTotal,
                ];
            }

            if (empty($draftItemsData)) {
                throw new \Exception("Please select at least one item with valid quantity to create a draft order.");
            }

            $promoCalc = app(\App\Services\PromotionalDiscountService::class)->calculateForItems(
                collect($draftItemsData)->map(fn ($d) => [
                    'product_id' => $d['request_item']->product_id,
                    'qty' => $d['draft_qty'],
                    'price' => $d['unit_price'],
                ])->all(),
                now()
            );
            $promotionalDiscount = (float) $promoCalc['total'];
            $grandTotal = max(0, $subTotal - $promotionalDiscount);

            // 1. Create Draft Order
            $draftOrder = DraftOrder::create([
                'draft_number'     => DraftOrder::generateDraftNumber(),
                'order_request_id' => $orderRequest->id,
                'dealer_id'        => $orderRequest->dealer_id,
                'sub_total'        => $subTotal,
                'discount'         => 0,
                'promotional_discount' => $promotionalDiscount,
                'carrying_charge'  => 0,
                'grand_total'      => $grandTotal,
                'note'             => $orderNote,
                'admin_notes'      => $adminNote,
                'status'           => 'draft',
                'creator_id'       => auth()->id(),
            ]);

            // 2. Create Draft Order Items & Deduct from Order Request Items
            foreach ($draftItemsData as $index => $data) {
                $requestItem = $data['request_item'];
                $draftQty    = $data['draft_qty'];

                DraftOrderItem::create([
                    'draft_order_id' => $draftOrder->id,
                    'product_id'     => $requestItem->product_id,
                    'qty'            => $draftQty,
                    'unit_price'     => $data['unit_price'],
                    'total'          => $data['item_total'],
                    'promotional_discount' => (float) ($promoCalc['lines'][$index]['discount'] ?? 0),
                ]);

                // Deduct from requested_qty
                $requestItem->requested_qty -= $draftQty;
                if ($requestItem->requested_qty <= 0 || ($requestItem->requested_qty - $requestItem->confirmed_qty) <= 0) {
                    $requestItem->delete();
                } else {
                    $requestItem->save();
                }
            }

            // 3. Update order request status or remove if no items remain
            $remainingCount = OrderRequestItem::where('order_request_id', $orderRequest->id)
                ->whereRaw('requested_qty > confirmed_qty')
                ->count();
            if ($remainingCount == 0) {
                OrderRequestItem::where('order_request_id', $orderRequest->id)->delete();
                $orderRequest->delete();
            } else {
                $previousStatus = $orderRequest->status;
                $orderRequest->status = 'partially_drafted';
                $orderRequest->save();

                OrderActivityService::logStatusChange(
                    order: $orderRequest,
                    fromStatus: $previousStatus,
                    toStatus: 'partially_drafted',
                    remarks: "Items moved to Draft Order #{$draftOrder->draft_number}."
                );
            }

            OrderActivityService::logCreated(
                order: $draftOrder,
                remarks: $adminNote ?: $orderNote,
                properties: [
                    'source_request' => $orderRequest->request_number ?? ('#' . $orderRequest->id),
                    'grand_total'    => (float)$draftOrder->grand_total,
                    'items_count'    => count($draftItemsData)
                ]
            );

            return $draftOrder;
        });
    }

    /**
     * Restore a draft item back to the original order request.
     */
    public function restoreDraftItemToOrderRequest($orderRequestId, $productId, $qty)
    {
        if (!$orderRequestId || $qty <= 0) {
            return;
        }

        $orderRequest = OrderRequest::withTrashed()->find($orderRequestId);
        if (!$orderRequest) {
            return;
        }
        if ($orderRequest->trashed()) {
            $orderRequest->restore();
        }

        $item = OrderRequestItem::where('order_request_id', $orderRequestId)
            ->where('product_id', $productId)
            ->first();

        if ($item) {
            $item->requested_qty += $qty;
            $item->save();
        } else {
            OrderRequestItem::create([
                'order_request_id' => $orderRequestId,
                'product_id'       => $productId,
                'requested_qty'    => $qty,
                'confirmed_qty'    => 0,
            ]);
        }

        if (in_array($orderRequest->status, ['drafted', 'partially_drafted'])) {
            $orderRequest->status = 'pending';
            $orderRequest->save();
        }
    }

    /**
     * Convert a Draft Order to an actual Dealer Order.
     */
    public function convertDraftToDealerOrder($draftOrderId)
    {
        return DB::transaction(function () use ($draftOrderId) {
            $draftOrder = DraftOrder::with(['items.product', 'dealer'])->findOrFail($draftOrderId);

            if ($draftOrder->status === 'converted') {
                throw new \Exception("This draft order has already been converted to an order.");
            }

            if ($draftOrder->items->count() === 0) {
                throw new \Exception("Cannot convert a draft order with no items.");
            }

            // Validate non-manufacture stock availability
            $stockService = app(\App\Services\StockService::class);
            $itemsForStock = $draftOrder->items->map(fn($it) => ['product_id' => $it->product_id, 'qty' => $it->qty])->toArray();
            $stockErrors = $stockService->validateAvailability($itemsForStock);
            if (!empty($stockErrors)) {
                throw new \Exception(implode(' ', $stockErrors));
            }

            // Recalculate promotional discount at conversion time (fresh offers)
            $promoCalc = app(\App\Services\PromotionalDiscountService::class)->calculateForItems(
                $draftOrder->items->map(fn ($it) => [
                    'product_id' => $it->product_id,
                    'qty' => $it->qty,
                    'price' => $it->unit_price,
                ])->all(),
                now()
            );
            $promotionalDiscount = (float) $promoCalc['total'];
            $discount = (float) ($draftOrder->discount ?? 0);
            $carrying = (float) ($draftOrder->carrying_charge ?? 0);
            $grandTotal = max(0, ((float) $draftOrder->sub_total - $discount - $promotionalDiscount) + $carrying);

            // Create DealerOrder
            $order = DealerOrder::create([
                'order_number'    => DealerOrder::generateOrderNumber(),
                'order_date'      => now(),
                'dealer_id'       => $draftOrder->dealer_id,
                'sub_total'       => $draftOrder->sub_total,
                'discount'        => $discount,
                'promotional_discount' => $promotionalDiscount,
                'carrying_charge' => $carrying,
                'grand_total'     => $grandTotal,
                'paid'            => 0,
                'due'             => $grandTotal,
                'note'            => $draftOrder->note,
                'admin_notes'     => $draftOrder->admin_notes,
                'request_date'    => $draftOrder->created_at,
                'creator_id'      => auth()->id(),
                'status'          => 'confirm',
            ]);

            // Create DealerOrderItems
            foreach ($draftOrder->items->values() as $index => $item) {
                DealerOrderItem::create([
                    'dealer_order_id' => $order->id,
                    'product_id'      => $item->product_id,
                    'qty'             => $item->qty,
                    'price'           => $item->unit_price,
                    'total'           => $item->total,
                    'promotional_discount' => (float) ($promoCalc['lines'][$index]['discount'] ?? 0),
                    'note'            => $item->note,
                ]);

                // Deduct stock for confirmed order
                $stockService->recordOut(
                    $item->product_id,
                    $item->qty,
                    'dealer_order',
                    $order->id,
                    $order->order_number,
                    "Converted from Draft Order - Dealer Order confirmed: {$order->order_number}",
                    auth()->id(),
                    false
                );
            }

            // Log conversion into Dealer Order
            OrderActivityService::logCreated(
                order: $order,
                remarks: "Converted from Draft Order #{$draftOrder->draft_number}.",
                properties: [
                    'source_draft' => $draftOrder->draft_number,
                    'grand_total'  => (float)$order->grand_total,
                    'items_count'  => $draftOrder->items->count(),
                ]
            );

            // Delete draft order and items so draft order is emptied upon conversion
            $draftOrder->items()->delete();
            $draftOrder->delete();

            return $order;
        });
    }

    public function resolveDealerUnitPrice(?Product $product, int $dealerId): float
    {
        if (!$product) {
            return 0.0;
        }

        if ((int) $product->is_manufacturer === 1) {
            try {
                $priceData = app(\App\Services\ProductPriceCalculator::class)->calculate($product->id, $dealerId);

                return (float) ($priceData['dealer_price'] ?? 0);
            } catch (\Exception $e) {
                $fallback = ($product->discount_price ?? 0) > 0
                    ? $product->discount_price
                    : ($product->selling_price ?? 0);

                return (float) $fallback;
            }
        }

        if (($product->discount_price ?? 0) > 0) {
            return (float) $product->discount_price;
        }

        return (float) ($product->selling_price ?? 0);
    }

    public function resolveAdminUnitPrice(?Product $product, int $dealerId): float
    {
        if (!$product) {
            return 0.0;
        }

        if ((int) $product->is_manufacturer === 1) {
            try {
                $priceData = app(\App\Services\ProductPriceCalculator::class)->calculate($product->id, $dealerId);

                return (float) ($priceData['dealer_price'] ?? 0);
            } catch (\Exception $e) {
                return 0.0;
            }
        }

        return (float) ($product->selling_price ?? 0);
    }

    /**
     * Preview pricing using today's offers (confirm-date rule).
     *
     * @param  'requested'|'pending'  $qtyMode
     */
    public function pricingForOrderRequest(OrderRequest $orderRequest, string $qtyMode = 'requested', bool $forAdmin = false): array
    {
        $orderRequest->loadMissing(['items.product']);
        $dealerId = (int) $orderRequest->dealer_id;

        $promoItems = [];
        $lines = [];
        $subTotal = 0.0;

        foreach ($orderRequest->items as $item) {
            $qty = $qtyMode === 'pending'
                ? max(0, (int) $item->requested_qty - (int) $item->confirmed_qty)
                : (int) $item->requested_qty;

            if ($qty <= 0) {
                continue;
            }

            $unitPrice = $forAdmin
                ? $this->resolveAdminUnitPrice($item->product, $dealerId)
                : $this->resolveDealerUnitPrice($item->product, $dealerId);

            $lineSubtotal = round($unitPrice * $qty, 2);
            $subTotal += $lineSubtotal;

            $promoItems[] = [
                'product_id' => (int) $item->product_id,
                'qty' => $qty,
                'unit_price' => $unitPrice,
            ];

            $lines[] = [
                'order_request_item_id' => (int) $item->id,
                'product_id' => (int) $item->product_id,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'line_subtotal' => $lineSubtotal,
                'promotional_discount' => 0.0,
                'line_total' => $lineSubtotal,
            ];
        }

        $promoCalc = app(PromotionalDiscountService::class)->calculateForItems($promoItems, now());

        foreach ($lines as $i => &$line) {
            $discount = (float) ($promoCalc['lines'][$i]['discount'] ?? 0);
            $line['promotional_discount'] = $discount;
            $line['line_total'] = max(0, round($line['line_subtotal'] - $discount, 2));
        }
        unset($line);

        $promotionalDiscount = (float) ($promoCalc['total'] ?? 0);

        return [
            'lines' => $lines,
            'sub_total' => round($subTotal, 2),
            'promotional_discount' => $promotionalDiscount,
            'grand_total' => max(0, round($subTotal - $promotionalDiscount, 2)),
        ];
    }
}
