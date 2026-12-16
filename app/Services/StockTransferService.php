<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Step 1: Any branch (toBranchId) creates a stock request to any other branch (fromBranchId).
     * Default status = pending. No stock moves yet.
     */
    public function createRequest(
        int $fromBranchId,
        int $toBranchId,
        array $items,
        ?string $note = null,
        ?int $adminId = null,
        ?int $branchUserId = null
    ): StockTransfer {
        if ($fromBranchId === $toBranchId) {
            throw ValidationException::withMessages([
                'from_branch_id' => 'Source branch and requesting branch cannot be the same.',
            ]);
        }

        $fromBranch = Branch::active()->find($fromBranchId);
        $toBranch = Branch::active()->find($toBranchId);

        if (!$fromBranch || !$toBranch) {
            throw ValidationException::withMessages([
                'branch' => 'Both source and destination branches must be active.',
            ]);
        }

        // Aggregate requested quantities by product_id
        $aggregated = [];
        foreach ($items as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $qty = round((float) ($row['requested_qty'] ?? $row['quantity'] ?? 0), 2);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $aggregated[$productId] = round(($aggregated[$productId] ?? 0.0) + $qty, 2);
        }

        if (empty($aggregated)) {
            throw ValidationException::withMessages([
                'items' => 'At least one product with a positive quantity is required.',
            ]);
        }

        return DB::transaction(function () use ($fromBranchId, $toBranchId, $aggregated, $note, $adminId, $branchUserId) {
            $transfer = StockTransfer::create([
                'transfer_number' => StockTransfer::generateTransferNumber(),
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'status' => StockTransfer::STATUS_PENDING,
                'request_note' => $note,
                'requested_by_admin_id' => $adminId,
                'requested_by_branch_user_id' => $branchUserId,
            ]);

            foreach ($aggregated as $productId => $qty) {
                Product::findOrFail($productId);
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $productId,
                    'requested_qty' => $qty,
                    'approved_qty' => null,
                    'received_qty' => null,
                ]);
            }

            return $transfer->load(['fromBranch', 'toBranch', 'items.product']);
        });
    }

    /**
     * Get total qty already approved (reserved) in other unreceived transfers from the same source branch.
     */
    public function getReservedApprovedQty(int $productId, int $fromBranchId, ?int $excludeTransferId = null): float
    {
        $query = StockTransferItem::where('product_id', $productId)
            ->whereHas('transfer', function ($q) use ($fromBranchId, $excludeTransferId) {
                $q->where('from_branch_id', $fromBranchId)
                  ->where('status', StockTransfer::STATUS_APPROVED);
                if ($excludeTransferId) {
                    $q->where('id', '!=', $excludeTransferId);
                }
            });

        return round((float) $query->sum('approved_qty'), 2);
    }

    /**
     * Net available stock for approving a new transfer from a source branch (physical - already approved/reserved).
     */
    public function getNetApprovableStock(int $productId, int $fromBranchId, ?int $excludeTransferId = null): float
    {
        $physical = $this->stockService->getAvailableStock($productId, $fromBranchId);
        $reserved = $this->getReservedApprovedQty($productId, $fromBranchId, $excludeTransferId);
        return max(0.0, round($physical - $reserved, 2));
    }

    /**
     * Step 2: Supplying branch (from_branch_id) approves a pending request.
     * Can increase or decrease approved_qty per item, strictly validated against source branch stock.
     * Stock does NOT transfer yet — it transfers only when the requesting branch receives it.
     */
    public function approve(
        StockTransfer $transfer,
        array $approvedQuantities,
        ?string $note = null,
        ?int $adminId = null,
        ?int $branchUserId = null,
        int $actingBranchId = Branch::MAIN_BRANCH_ID
    ): StockTransfer {
        return DB::transaction(function () use ($transfer, $approvedQuantities, $note, $adminId, $branchUserId, $actingBranchId) {
            $locked = StockTransfer::with('items.product')->lockForUpdate()->findOrFail($transfer->id);

            if ($locked->status !== StockTransfer::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => "Only pending stock requests can be approved (current status: {$locked->status}).",
                ]);
            }

            if ((int) $locked->from_branch_id !== $actingBranchId) {
                throw ValidationException::withMessages([
                    'branch' => 'Only the supplying branch can approve this stock transfer request.',
                ]);
            }

            $totalApproved = 0.0;
            $errors = [];

            foreach ($locked->items as $item) {
                $rawQty = $approvedQuantities[$item->id] ?? $approvedQuantities[(string) $item->id] ?? null;
                if ($rawQty === null || $rawQty === '') {
                    $errors["items.{$item->id}"] = "Approved quantity is required for '{$item->product?->name}'.";
                    continue;
                }

                $qty = round((float) $rawQty, 2);
                if ($qty < 0) {
                    $errors["items.{$item->id}"] = "Approved quantity cannot be negative for '{$item->product?->name}'.";
                    continue;
                }

                if ($qty > 0) {
                    // Strict physical stock validation minus already-approved (reserved) transfers in source branch
                    $physical = $this->stockService->getAvailableStock($item->product_id, $locked->from_branch_id);
                    $reserved = $this->getReservedApprovedQty($item->product_id, $locked->from_branch_id, $locked->id);
                    $netAvailable = max(0.0, round($physical - $reserved, 2));
                    if ($netAvailable < $qty) {
                        $errors["items.{$item->id}"] = "Insufficient available stock in source branch for '{$item->product?->name}'. Physical: {$physical}, Reserved in other approved requests: {$reserved}, Net Available: {$netAvailable}, Approved: {$qty}.";
                        continue;
                    }
                    $totalApproved += $qty;
                }
            }

            if (!empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            if ($totalApproved <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must have an approved quantity greater than 0.',
                ]);
            }

            foreach ($locked->items as $item) {
                $qty = round((float) ($approvedQuantities[$item->id] ?? $approvedQuantities[(string) $item->id] ?? 0), 2);
                $item->approved_qty = $qty;
                $item->save();
            }

            $locked->status = StockTransfer::STATUS_APPROVED;
            $locked->approve_note = $note;
            $locked->approved_by_admin_id = $adminId;
            $locked->approved_by_branch_user_id = $branchUserId;
            $locked->approved_at = now();
            $locked->save();

            return $locked->fresh(['fromBranch', 'toBranch', 'items.product']);
        });
    }

    /**
     * Step 3: Requesting branch (to_branch_id) receives an approved request.
     * Strictly enforces received_qty === approved_qty (cannot receive more OR less).
     * Atomically transfers stock OUT from from_branch_id and IN to to_branch_id.
     */
    public function receive(
        StockTransfer $transfer,
        array $receivedQuantities = [],
        ?string $note = null,
        ?int $adminId = null,
        ?int $branchUserId = null,
        int $actingBranchId = Branch::MAIN_BRANCH_ID
    ): StockTransfer {
        return DB::transaction(function () use ($transfer, $receivedQuantities, $note, $adminId, $branchUserId, $actingBranchId) {
            $locked = StockTransfer::with('items.product')->lockForUpdate()->findOrFail($transfer->id);

            if ($locked->status !== StockTransfer::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => "Only approved stock requests can be received (current status: {$locked->status}).",
                ]);
            }

            if ((int) $locked->to_branch_id !== $actingBranchId) {
                throw ValidationException::withMessages([
                    'branch' => 'Only the requesting branch can receive this stock transfer.',
                ]);
            }

            // Strictly verify received_qty == approved_qty for every item
            $errors = [];
            foreach ($locked->items as $item) {
                $approvedQty = round((float) ($item->approved_qty ?? 0), 2);
                if (!empty($receivedQuantities)) {
                    $rawRecv = $receivedQuantities[$item->id] ?? $receivedQuantities[(string) $item->id] ?? null;
                    if ($rawRecv === null || $rawRecv === '') {
                        $errors["items.{$item->id}"] = "Received quantity is required for '{$item->product?->name}'.";
                        continue;
                    }
                    $recvQty = round((float) $rawRecv, 2);
                    if (abs($recvQty - $approvedQty) > 0.001) {
                        $errors["items.{$item->id}"] = "Received quantity ({$recvQty}) for '{$item->product?->name}' must exactly match approved quantity ({$approvedQty}).";
                        continue;
                    }
                }

                // Re-check source branch stock at receive time (concurrency safety)
                if ($approvedQty > 0) {
                    $available = $this->stockService->getAvailableStock($item->product_id, $locked->from_branch_id);
                    if ($available < $approvedQty) {
                        $errors["items.{$item->id}"] = "Source branch no longer has sufficient stock for '{$item->product?->name}'. Available: {$available}, Approved: {$approvedQty}.";
                    }
                }
            }

            if (!empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            // Execute atomic stock movement: OUT from supplying branch, IN to requesting branch
            $actorUserId = $adminId ?? $branchUserId;
            foreach ($locked->items as $item) {
                $approvedQty = round((float) ($item->approved_qty ?? 0), 2);
                $item->received_qty = $approvedQty;
                $item->save();

                if ($approvedQty <= 0) {
                    continue;
                }

                $this->stockService->recordOut(
                    productId: $item->product_id,
                    quantity: $approvedQty,
                    sourceType: 'stock_transfer_out',
                    sourceId: $locked->id,
                    reference: $locked->transfer_number,
                    note: "Stock transfer {$locked->transfer_number} to {$locked->toBranch?->name}",
                    userId: $actorUserId,
                    enforceAvailability: true,
                    branchId: $locked->from_branch_id,
                    allowManufactureBypass: false
                );

                $this->stockService->recordIn(
                    productId: $item->product_id,
                    quantity: $approvedQty,
                    sourceType: 'stock_transfer_in',
                    sourceId: $locked->id,
                    reference: $locked->transfer_number,
                    note: "Stock transfer {$locked->transfer_number} from {$locked->fromBranch?->name}",
                    userId: $actorUserId,
                    branchId: $locked->to_branch_id
                );
            }

            $locked->status = StockTransfer::STATUS_RECEIVED;
            $locked->receive_note = $note;
            $locked->received_by_admin_id = $adminId;
            $locked->received_by_branch_user_id = $branchUserId;
            $locked->received_at = now();
            $locked->save();

            return $locked->fresh(['fromBranch', 'toBranch', 'items.product']);
        });
    }

    /**
     * Cancel a pending or approved request (never a received one).
     */
    public function cancel(
        StockTransfer $transfer,
        ?string $reason = null,
        ?int $adminId = null,
        ?int $branchUserId = null,
        int $actingBranchId = Branch::MAIN_BRANCH_ID,
        bool $isSuperAdmin = false
    ): StockTransfer {
        return DB::transaction(function () use ($transfer, $reason, $adminId, $branchUserId, $actingBranchId, $isSuperAdmin) {
            $locked = StockTransfer::lockForUpdate()->findOrFail($transfer->id);

            if (!in_array($locked->status, [StockTransfer::STATUS_PENDING, StockTransfer::STATUS_APPROVED], true)) {
                throw ValidationException::withMessages([
                    'status' => "Only pending or approved stock requests can be cancelled (current status: {$locked->status}).",
                ]);
            }

            if (
                !$isSuperAdmin &&
                (int) $locked->from_branch_id !== $actingBranchId &&
                (int) $locked->to_branch_id !== $actingBranchId
            ) {
                throw ValidationException::withMessages([
                    'branch' => 'You are not authorized to cancel this stock transfer request.',
                ]);
            }

            $locked->status = StockTransfer::STATUS_CANCELLED;
            $locked->cancel_reason = $reason;
            $locked->cancelled_by_admin_id = $adminId;
            $locked->cancelled_by_branch_user_id = $branchUserId;
            $locked->cancelled_at = now();
            $locked->save();

            return $locked->fresh(['fromBranch', 'toBranch', 'items.product']);
        });
    }
}
