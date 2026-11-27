<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\ProductRecipeItem;
use Illuminate\Http\Request;

class ProductRecipeWriter
{
    public function sync(Product $product, Request $request, ?ProductRecipe $recipe = null): ProductRecipe
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($product, $request, $recipe) {
            $recipe = $recipe ?: ProductRecipe::firstOrNew(['product_id' => $product->id]);

            $oldImages = is_array($recipe->manufacture_images) ? $recipe->manufacture_images : [];
            $rawExisting = $request->input('existing_images', []);
            if (!is_array($rawExisting)) {
                $rawExisting = [];
            }

            // Only accept safe relative paths inside uploads/product_recipes/
            $existingImages = array_values(array_filter($rawExisting, function ($path) {
                if (!is_string($path)) {
                    return false;
                }
                $normalized = ltrim($path, '/');
                return str_starts_with($normalized, 'uploads/product_recipes/') && !str_contains($normalized, '..');
            }));

            foreach ($oldImages as $oldImage) {
                $normalizedOld = is_string($oldImage) ? ltrim($oldImage, '/') : '';
                if (
                    $normalizedOld !== ''
                    && str_starts_with($normalizedOld, 'uploads/product_recipes/')
                    && !str_contains($normalizedOld, '..')
                    && !in_array($oldImage, $existingImages, true)
                    && file_exists(public_path($normalizedOld))
                ) {
                    @unlink(public_path($normalizedOld));
                }
            }

            $manufactureImages = $existingImages;
            if ($request->hasFile('manufacture_images')) {
                $uploadDir = public_path('uploads/product_recipes');
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                foreach ($request->file('manufacture_images') as $file) {
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move($uploadDir, $filename);
                    $manufactureImages[] = 'uploads/product_recipes/' . $filename;
                }
            }

            $globalProfitType = $request->input('global_profit_type', 'percentage');

            $recipe->fill([
                'product_id' => $product->id,
                'cost_setting_id' => $request->filled('cost_setting_id') ? $request->cost_setting_id : null,
                'body_charge' => $request->filled('body_charge') ? $request->body_charge : 0,
                'finishing_charge' => $request->filled('finishing_charge') ? $request->finishing_charge : 0,
                'bearing' => $request->filled('bearing') ? $request->bearing : 0,
                'stone' => $request->filled('stone') ? $request->stone : 0,
                'electric_bill' => $request->filled('electric_bill') ? $request->electric_bill : 0,
                'gas_bill' => $request->filled('gas_bill') ? $request->gas_bill : 0,
                'box_price' => $request->filled('box_price') ? $request->box_price : 0,
                'carrying_charge' => $request->filled('carrying_charge') ? $request->carrying_charge : 0,
                'wire_price' => $request->filled('wire_price') ? $request->wire_price : 0,
                'pitol_price' => $request->filled('pitol_price') ? $request->pitol_price : 0,
                'dealer_profit_percent' => $request->filled('dealer_profit_percent') ? $request->dealer_profit_percent : 0,
                'dealer_profit_type' => $request->input('dealer_profit_type', $globalProfitType),
                'special_dealer_profit_percent' => $request->filled('special_dealer_profit_percent') ? $request->special_dealer_profit_percent : 0,
                'special_dealer_profit_type' => $request->input('special_dealer_profit_type', $globalProfitType),
                'normal_customer_profit_percent' => $request->filled('normal_customer_profit_percent') ? $request->normal_customer_profit_percent : 0,
                'normal_customer_profit_type' => $request->input('normal_customer_profit_type', $globalProfitType),
                'manufacture_images' => $manufactureImages,
            ]);
            $recipe->save();

            $recipe->items()->delete();

            $rawMaterialIds = $request->input('raw_material_id', []);
            if (is_array($rawMaterialIds)) {
                foreach ($rawMaterialIds as $key => $rawMaterialId) {
                    if (!$rawMaterialId) {
                        continue;
                    }

                    $thickness = $request->input('thickness.' . $key, 0) ?? 0;
                    $width = $request->input('width.' . $key, 0) ?? 0;
                    $height = $request->input('height.' . $key, 0) ?? 0;
                    $area = $request->input('area.' . $key, 0) ?? 0;
                    $gradeValue = $request->input('grade_value.' . $key, 0) ?? 0;

                    $numArea = (float) $area;
                    $numGrade = (float) $gradeValue;
                    $qty = ($numArea > 0 && $numGrade > 0)
                        ? round($numArea * $numGrade, 2)
                        : ($request->input('qty.' . $key, 0) ?? 0);

                    ProductRecipeItem::create([
                        'product_recipe_id' => $recipe->id,
                        'raw_material_product_id' => $rawMaterialId,
                        'thickness' => $thickness,
                        'width' => $width,
                        'height' => $height,
                        'area' => $area,
                        'grade_value' => $gradeValue,
                        'qty' => $qty,
                    ]);
                }
            }

            try {
                $calculator = app(ProductPriceCalculator::class);
                $quote = $calculator->quote($product->id);
                if (isset($quote['total_cost_price']) && (float) $quote['total_cost_price'] > 0) {
                    $product->update(['cost_price' => $quote['total_cost_price']]);
                }
            } catch (\Throwable $e) {
                // Silently fallback if quote calculation fails
            }

            return $recipe;
        });
    }
}
