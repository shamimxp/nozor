<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchProduct;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Resolve current stock for a product in a specific branch.
     */
    public function getAvailableStock(int $productId, ?int $branchId = null): float
    {
        $branchId = $branchId ?: Branch::MAIN_BRANCH_ID;

        $bp = BranchProduct::where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->first();

        if ($bp) {
            return (float) ($bp->stock ?? 0);
        }

        if ($branchId === Branch::MAIN_BRANCH_ID) {
            $product = Product::find($productId);
            return (float) ($product?->stock ?? 0);
        }

        return 0.0;
    }

    /**
     * Check if a product has sufficient available stock for an order or transfer.
     * In Main Branch (branch_id = 1), manufacture products bypass stock check for orders
     * unless $allowManufactureBypass is false (e.g., stock transfers).
     * In Sub-Branches (branch_id != 1), manufacture products NEVER bypass stock check.
     */
    public function canFulfill(
        int $productId,
        float $quantity,
        ?int $branchId = null,
        bool $allowManufactureBypass = true
    ): bool {
        $branchId = $branchId ?: Branch::MAIN_BRANCH_ID;
        $product = Product::find($productId);
        if (!$product) {
            return false;
        }

        if ($branchId === Branch::MAIN_BRANCH_ID && $allowManufactureBypass && $product->is_manufacturer) {
            return true;
        }

        return $this->getAvailableStock($productId, $branchId) >= $quantity;
    }

    /**
     * Validate an array of items for stock availability in a given branch.
     * Items format: [['product_id' => ..., 'qty' => ...], ...]
     */
    public function validateAvailability(
        array $items,
        ?int $branchId = null,
        bool $allowManufactureBypass = true
    ): array {
        $branchId = $branchId ?: Branch::MAIN_BRANCH_ID;
        $errors = [];
        $totalsByProduct = [];

        foreach ($items as $item) {
            $productId = $item['product_id'] ?? $item['id'] ?? null;
            $qty = (float) ($item['qty'] ?? $item['quantity'] ?? 0);

            if (!$productId || $qty <= 0) {
                continue;
            }

            $totalsByProduct[(int) $productId] = ($totalsByProduct[(int) $productId] ?? 0.0) + $qty;
        }

        foreach ($totalsByProduct as $productId => $qty) {
            $product = Product::find($productId);
            if (!$product) {
                $errors[] = "Product ID #{$productId} not found.";
                continue;
            }

            $bypass = ($branchId === Branch::MAIN_BRANCH_ID && $allowManufactureBypass && $product->is_manufacturer);
            if (!$bypass) {
                $currentStock = $this->getAvailableStock($productId, $branchId);
                if ($currentStock < $qty) {
                    $errors[] = "Insufficient stock for '{$product->name}'. Available: {$currentStock}, Requested: {$qty}.";
                }
            }
        }

        return $errors;
    }

    /**
     * Record Stock IN for a specific branch (defaults to Main Branch).
     */
    public function recordIn(
        int $productId,
        float $quantity,
        string $sourceType,
        ?int $sourceId = null,
        ?string $reference = null,
        ?string $note = null,
        ?int $userId = null,
        ?int $branchId = null
    ): Stock {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException("Quantity must be greater than 0.");
        }

        $branchId = $branchId ?: Branch::MAIN_BRANCH_ID;

        return DB::transaction(function () use ($productId, $quantity, $sourceType, $sourceId, $reference, $note, $userId, $branchId) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            $bp = BranchProduct::where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if (!$bp) {
                $initialStock = ($branchId === Branch::MAIN_BRANCH_ID) ? (float) ($product->stock ?? 0) : 0.0;
                $bp = BranchProduct::create([
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'stock' => $initialStock,
                    'status' => true,
                ]);
                $bp = BranchProduct::where('id', $bp->id)->lockForUpdate()->first();
            }

            $beforeStock = ($branchId === Branch::MAIN_BRANCH_ID)
                ? (float) ($product->stock ?? $bp->stock ?? 0)
                : (float) ($bp->stock ?? 0);

            $afterStock = round($beforeStock + $quantity, 2);

            $bp->stock = $afterStock;
            $bp->save();

            if ($branchId === Branch::MAIN_BRANCH_ID) {
                $product->stock = $afterStock;
                $product->save();
            }

            $stockType = match ($sourceType) {
                'manufacture_receive' => 'production',
                'purchase' => 'purchase',
                'stock_adjustment', 'stock_adjustment_reversal' => 'adjustment',
                'stock_transfer_in', 'stock_transfer_out' => 'transfer',
                default => 'other',
            };

            return Stock::create([
                'branch_id'    => $branchId,
                'product_id'   => $product->id,
                'quantity'     => $quantity,
                'type'         => 'in',
                'purchase_id'  => $sourceType === 'purchase' ? $sourceId : null,
                'stock_type'   => $stockType,
                'before_stock' => $beforeStock,
                'after_stock'  => $afterStock,
                'source_type'  => $sourceType,
                'source_id'    => $sourceId,
                'reference_no' => $reference,
                'note'         => $note,
                'created_by'   => $userId ?? auth('admin')->id() ?? auth()->id(),
            ]);
        });
    }

    /**
     * Record Stock OUT for a specific branch (defaults to Main Branch).
     */
    public function recordOut(
        int $productId,
        float $quantity,
        string $sourceType,
        ?int $sourceId = null,
        ?string $reference = null,
        ?string $note = null,
        ?int $userId = null,
        bool $enforceAvailability = true,
        ?int $branchId = null,
        bool $allowManufactureBypass = true
    ): Stock {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException("Quantity must be greater than 0.");
        }

        $branchId = $branchId ?: Branch::MAIN_BRANCH_ID;

        return DB::transaction(function () use (
            $productId,
            $quantity,
            $sourceType,
            $sourceId,
            $reference,
            $note,
            $userId,
            $enforceAvailability,
            $branchId,
            $allowManufactureBypass
        ) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            $bp = BranchProduct::where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if (!$bp && $branchId === Branch::MAIN_BRANCH_ID) {
                $bp = BranchProduct::create([
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'stock' => (float) ($product->stock ?? 0),
                    'status' => true,
                ]);
                $bp = BranchProduct::where('id', $bp->id)->lockForUpdate()->first();
            }

            $beforeStock = ($branchId === Branch::MAIN_BRANCH_ID)
                ? (float) ($product->stock ?? $bp?->stock ?? 0)
                : (float) ($bp?->stock ?? 0);

            $bypassManufacture = ($branchId === Branch::MAIN_BRANCH_ID && $allowManufactureBypass && $product->is_manufacturer);

            if ($enforceAvailability && !$bypassManufacture && $beforeStock < $quantity) {
                throw ValidationException::withMessages([
                    'stock' => "Insufficient stock for '{$product->name}'. Available: {$beforeStock}, Requested: {$quantity}.",
                ]);
            }

            $afterStock = round($beforeStock - $quantity, 2);

            if ($bp) {
                $bp->stock = $afterStock;
                $bp->save();
            }

            if ($branchId === Branch::MAIN_BRANCH_ID) {
                $product->stock = $afterStock;
                $product->save();
            }

            $stockType = match ($sourceType) {
                'stock_adjustment', 'stock_adjustment_reversal' => 'adjustment',
                'stock_transfer_in', 'stock_transfer_out' => 'transfer',
                default => 'order',
            };

            return Stock::create([
                'branch_id'    => $branchId,
                'product_id'   => $product->id,
                'quantity'     => $quantity,
                'type'         => 'out',
                'purchase_id'  => null,
                'stock_type'   => $stockType,
                'before_stock' => $beforeStock,
                'after_stock'  => $afterStock,
                'source_type'  => $sourceType,
                'source_id'    => $sourceId,
                'reference_no' => $reference,
                'note'         => $note,
                'created_by'   => $userId ?? auth('admin')->id() ?? auth()->id(),
            ]);
        });
    }

    /**
     * Revert / Return Stock (e.g. order cancelled after previous stock deduction).
     */
    public function recordReversal(
        int $productId,
        float $quantity,
        string $sourceType,
        ?int $sourceId = null,
        ?string $reference = null,
        ?string $note = null,
        ?int $userId = null,
        ?int $branchId = null
    ): Stock {
        return $this->recordIn(
            $productId,
            $quantity,
            $sourceType,
            $sourceId,
            $reference,
            $note ?? "Order cancelled - stock returned",
            $userId,
            $branchId
        );
    }
}
