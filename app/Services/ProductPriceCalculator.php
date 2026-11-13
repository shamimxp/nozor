<?php

namespace App\Services;

use App\Models\ProductRecipe;
use App\Models\Dealer;
use App\Models\WebSetting;

class ProductPriceCalculator
{
    public function calculate(int $productId, ?int $dealerId = null): array
    {
        $recipe = ProductRecipe::with(['items.rawMaterialProduct', 'costSetting.items.costHead'])
            ->where('product_id', $productId)
            ->firstOrFail();

        $dealer = $dealerId ? Dealer::find($dealerId) : null;

        // 1. Material cost (recomputed live from current material price/grade)
        $itemBreakdown = [];
        $materialCost = 0;

        foreach ($recipe->items as $item) {
            $material = $item->rawMaterialProduct;

            $qty  = round($item->area * $material->grade_value, 2);
            $cost = round($qty * $material->price_per_unit, 2);

            $materialCost += round($cost);

            $itemBreakdown[] = [
                'material'   => $material->name,
                'area'       => $item->area,
                'grade_value'=> $material->grade_value,
                'qty'        => round($qty),
                'unit_price' => $material->price_per_unit,
                'cost'       => round($cost),
            ];
        }

        // 2. Fixed charges (dynamically loaded from linked CostSetting if available, otherwise legacy fields)
        if ($recipe->costSetting && $recipe->costSetting->items->isNotEmpty()) {
            $charges = [];
            foreach ($recipe->costSetting->items as $csItem) {
                if ($csItem->costHead && (int) $csItem->costHead->status !== 1) {
                    continue;
                }
                $charges[] = (float) $csItem->cost_price;
            }
            $chargesTotal = array_sum($charges);
        } else {
            $charges = [
                'body_charge'      => (float) $recipe->body_charge,
                'finishing_charge' => (float) $recipe->finishing_charge,
                'bearing'          => (float) $recipe->bearing,
                'stone'            => (float) $recipe->stone,
                'electric_bill'    => (float) $recipe->electric_bill,
                'gas_bill'         => (float) $recipe->gas_bill,
                'box_price'        => (float) $recipe->box_price,
                'carrying_charge'  => (float) $recipe->carrying_charge,
                'wire_price'       => (float) $recipe->wire_price,
                'pitol_price'      => (float) ($recipe->pitol_price ?? 0),
            ];
            $chargesTotal = array_sum($charges);
        }

        // 3. Total cost price
        $totalCostPrice = round($materialCost + $chargesTotal, 2);

        // 4–5. Dealer and retail prices dynamically use the profit configured in the recipe
        $priced = $this->pricesFromCost($totalCostPrice, $dealer, $recipe);
        $profitPercent = $priced['profit_percent'];
        $profitAmount = $priced['profit_amount'];
        $dealerPrice = $priced['dealer_price'];
        $retailPrice = $priced['retail_price'];

        return [
            'product_id'        => $productId,
            'dealer_id'         => $dealerId,
            'dealer_type'       => ($dealer && $dealer->is_special) ? 'special' : 'normal',
            'items'             => $itemBreakdown,
            'material_cost'     => round($materialCost, 2),
            'charges_total'     => round($chargesTotal, 2),
            'total_cost_price'  => round($totalCostPrice, 2),
            'profit_percent'    => round($profitPercent, 2),
            'profit_amount'     => round($profitAmount, 2),
            'dealer_price'      => round($dealerPrice, 2),
            'retail_price'      => round($retailPrice, 2),
        ];
    }

    /**
     * Regular-sale prices from a cost amount based on product recipe configuration.
     */
    public function pricesFromCost(float $cost, ?Dealer $dealer = null, ?ProductRecipe $recipe = null): array
    {
        if ($dealer && $dealer->is_special) {
            $profitVal = $recipe ? (float) ($recipe->special_dealer_profit_percent ?? 0) : 0;
            $profitType = $recipe ? ($recipe->special_dealer_profit_type ?? 'percentage') : 'percentage';
        } else {
            $profitVal = $recipe ? (float) ($recipe->dealer_profit_percent ?? 0) : 0;
            $profitType = $recipe ? ($recipe->dealer_profit_type ?? 'percentage') : 'percentage';
        }

        $retailVal = $recipe ? (float) ($recipe->normal_customer_profit_percent ?? 0) : 0;
        $retailType = $recipe ? ($recipe->normal_customer_profit_type ?? 'percentage') : 'percentage';

        return $this->applyProfit($cost, $profitVal, $profitType, $retailVal, $retailType);
    }

    /**
     * Cost, both dealer prices, and the regular retail price for a recipe product.
     */
    public function quote(int $productId): array
    {
        $recipe = ProductRecipe::with(['costSetting.items', 'items.rawMaterialProduct'])->where('product_id', $productId)->first();
        $result = $this->calculate($productId, null);

        $regularDealerVal = $recipe ? (float) ($recipe->dealer_profit_percent ?? 0) : 0;
        $regularDealerType = $recipe ? ($recipe->dealer_profit_type ?? 'percentage') : 'percentage';

        $specialDealerVal = $recipe ? (float) ($recipe->special_dealer_profit_percent ?? 0) : 0;
        $specialDealerType = $recipe ? ($recipe->special_dealer_profit_type ?? 'percentage') : 'percentage';

        $retailVal = $recipe ? (float) ($recipe->normal_customer_profit_percent ?? 0) : 0;
        $retailType = $recipe ? ($recipe->normal_customer_profit_type ?? 'percentage') : 'percentage';

        $cost = (float) $result['total_cost_price'];
        $regular = $this->applyProfit($cost, $regularDealerVal, $regularDealerType, $retailVal, $retailType);
        $special = $this->applyProfit($cost, $specialDealerVal, $specialDealerType, $retailVal, $retailType);

        $result['regular_dealer_percent'] = $regularDealerVal;
        $result['regular_dealer_type'] = $regularDealerType;
        $result['regular_dealer_profit_amount'] = round($regular['profit_amount'], 2);
        $result['regular_dealer_price'] = round($regular['dealer_price'], 2);

        $result['special_dealer_percent'] = $specialDealerVal;
        $result['special_dealer_type'] = $specialDealerType;
        $result['special_dealer_profit_amount'] = round($special['profit_amount'], 2);
        $result['special_dealer_price'] = round($special['dealer_price'], 2);

        $result['customer_profit_percent'] = $retailVal;
        $result['customer_profit_type'] = $retailType;
        $result['customer_profit_amount'] = round($regular['retail_profit_amount'], 2);
        $result['regular_price'] = round($regular['retail_price'], 2);

        return $result;
    }

    public function profitSettings(): array
    {
        $setting = WebSetting::first();

        return [
            'regular' => ($setting && $setting->dealer_profit_percent !== null)
                ? (float) $setting->dealer_profit_percent
                : 0.0,
            'special' => ($setting && $setting->special_dealer_profit_percent !== null)
                ? (float) $setting->special_dealer_profit_percent
                : 0.0,
        ];
    }

    private function applyProfit(float $cost, float $profitValue, string $profitType = 'percentage', ?float $retailProfitValue = null, string $retailProfitType = 'percentage'): array
    {
        // Dealer profit amount
        if ($profitType === 'fixed') {
            $profitAmount = round($profitValue, 2);
            $dealerPrice = round($cost + $profitAmount, 2);
        } else {
            $profitAmount = round($cost * ($profitValue / 100), 2);
            $dealerPrice = round($cost + $profitAmount, 2);
        }

        // Retail / Normal Customer price
        $retailProfit = (float) ($retailProfitValue ?? 0);
        if ($retailProfitType === 'fixed') {
            $retailProfitAmount = round($retailProfit, 2);
            $retailPrice = round($cost + $retailProfitAmount, 2);
        } else {
            $retailProfitAmount = round($cost * ($retailProfit / 100), 2);
            $retailPrice = round($cost + $retailProfitAmount, 2);
        }

        return [
            'profit_percent'       => $profitValue,
            'profit_type'          => $profitType,
            'profit_amount'        => $profitAmount,
            'dealer_price'         => $dealerPrice,
            'retail_profit_amount' => $retailProfitAmount,
            'retail_price'         => $retailPrice,
        ];
    }
}
