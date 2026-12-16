<?php

namespace App\Services;

use App\Models\Dealer;
use App\Models\DealerIncentive;
use App\Models\DealerOrder;
use App\Models\DealerWalletTransaction;
use App\Models\ReturnOrder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DealerIncentiveService
{
    public function __construct(
        protected DealerWalletService $walletService
    ) {}

    /**
     * Calculate a dealer's eligible Net Product Value for a single calendar year.
     * Formula: Delivered Orders (sub_total - discount - promotional_discount, excluding carrying_charge) - Approved Returns.
     */
    public function calculateYearlyEligibleBuyAmount(int $dealerId, int $year): array
    {
        $dealer = Dealer::findOrFail($dealerId);

        $orderAgg = DealerOrder::where('dealer_id', $dealerId)
            ->where('status', 'delivered')
            ->whereYear(DB::raw('COALESCE(order_date, created_at)'), $year)
            ->select(
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('COALESCE(SUM(GREATEST(0, COALESCE(sub_total, 0) - COALESCE(discount, 0) - COALESCE(promotional_discount, 0))), 0) as gross_product_amount'),
                DB::raw('COALESCE(SUM(COALESCE(carrying_charge, 0)), 0) as carrying_charge_excluded'),
                DB::raw('COALESCE(SUM(COALESCE(grand_total, 0)), 0) as total_grand_amount')
            )
            ->first();

        $returnsDeducted = (float) ReturnOrder::where('party_type', Dealer::class)
            ->where('party_id', $dealerId)
            ->where('status', 'approved')
            ->whereYear(DB::raw('COALESCE(return_date, created_at)'), $year)
            ->sum('refund_amount');

        $eligibleOrdersCount = (int) ($orderAgg->orders_count ?? 0);
        $grossProductAmount = round((float) ($orderAgg->gross_product_amount ?? 0), 2);
        $carryingExcluded = round((float) ($orderAgg->carrying_charge_excluded ?? 0), 2);
        $returnsDeducted = round($returnsDeducted, 2);
        $baseBuyAmount = round(max(0, $grossProductAmount - $returnsDeducted), 2);

        $existing = DealerIncentive::where('dealer_id', $dealerId)
            ->where('incentive_year', $year)
            ->whereIn('status', [DealerIncentive::STATUS_PENDING, DealerIncentive::STATUS_CREDITED])
            ->first();

        return [
            'dealer_id'                => $dealer->id,
            'dealer_name'              => $dealer->name,
            'shop_name'                => $dealer->shop_name,
            'wallet_balance'           => (float) ($dealer->wallet_balance ?? 0),
            'incentive_year'           => $year,
            'eligible_orders_count'    => $eligibleOrdersCount,
            'gross_product_amount'     => $grossProductAmount,
            'carrying_charge_excluded' => $carryingExcluded,
            'returns_deducted'         => $returnsDeducted,
            'base_buy_amount'          => $baseBuyAmount,
            'already_exists'           => (bool) $existing,
            'existing_incentive'       => $existing ? [
                'id'                => $existing->id,
                'incentive_no'      => $existing->incentive_no,
                'status'            => $existing->status,
                'calculated_amount' => (float) $existing->calculated_amount,
            ] : null,
        ];
    }

    /**
     * Step 1: Create a Pending yearly incentive for review & approval.
     * Strictly enforces 1 active (pending/credited) incentive per dealer per year.
     */
    public function createPendingIncentive(
        int $dealerId,
        int $year,
        string $type,
        float $value,
        ?string $note = null,
        ?int $adminId = null
    ): DealerIncentive {
        if (!in_array($type, [DealerIncentive::TYPE_FIXED, DealerIncentive::TYPE_PERCENTAGE], true)) {
            throw new InvalidArgumentException('Invalid incentive type.');
        }

        if ($value <= 0) {
            throw new InvalidArgumentException('Incentive value must be greater than 0.');
        }

        if ($type === DealerIncentive::TYPE_PERCENTAGE && $value > 100) {
            throw new InvalidArgumentException('Percentage incentive cannot exceed 100%.');
        }

        return DB::transaction(function () use ($dealerId, $year, $type, $value, $note, $adminId) {
            $dealer = Dealer::lockForUpdate()->findOrFail($dealerId);

            // Enforce 1 incentive per dealer per calendar year
            $duplicate = DealerIncentive::where('dealer_id', $dealer->id)
                ->where('incentive_year', $year)
                ->whereIn('status', [DealerIncentive::STATUS_PENDING, DealerIncentive::STATUS_CREDITED])
                ->lockForUpdate()
                ->first();

            if ($duplicate) {
                throw new InvalidArgumentException(
                    "Dealer {$dealer->name} already has a {$duplicate->status} incentive (#{$duplicate->incentive_no}) for year {$year}. Only one incentive per year is allowed."
                );
            }

            $calc = $this->calculateYearlyEligibleBuyAmount($dealer->id, $year);
            $baseBuyAmount = (float) $calc['base_buy_amount'];

            if ($type === DealerIncentive::TYPE_PERCENTAGE) {
                if ($baseBuyAmount <= 0) {
                    throw new InvalidArgumentException(
                        "Cannot calculate percentage incentive for year {$year} because Net Delivered Product Value is ৳0.00."
                    );
                }
                $calculatedAmount = round(($baseBuyAmount * $value) / 100, 2);
            } else {
                $calculatedAmount = round($value, 2);
            }

            if ($calculatedAmount <= 0) {
                throw new InvalidArgumentException('Calculated incentive amount must be greater than 0.');
            }

            $userId = $adminId ?? (auth('admin')->id() ?? auth()->id());

            return DealerIncentive::create([
                'incentive_no'             => DealerIncentive::generateIncentiveNo($year),
                'dealer_id'                => $dealer->id,
                'incentive_year'           => $year,
                'eligible_orders_count'    => $calc['eligible_orders_count'],
                'gross_product_amount'     => $calc['gross_product_amount'],
                'carrying_charge_excluded' => $calc['carrying_charge_excluded'],
                'returns_deducted'         => $calc['returns_deducted'],
                'base_buy_amount'          => $baseBuyAmount,
                'incentive_type'           => $type,
                'incentive_value'          => round($value, 2),
                'calculated_amount'        => $calculatedAmount,
                'status'                   => DealerIncentive::STATUS_PENDING,
                'note'                     => $note,
                'created_by'               => $userId,
            ]);
        });
    }

    /**
     * Step 2: Approve a pending incentive and atomically credit it to Dealer Wallet
     * (without creating a cash Collection record) + trigger existing FIFO settlement.
     */
    public function approveAndCredit(int $incentiveId, ?int $adminId = null): array
    {
        return DB::transaction(function () use ($incentiveId, $adminId) {
            $incentive = DealerIncentive::lockForUpdate()->findOrFail($incentiveId);

            if ($incentive->status !== DealerIncentive::STATUS_PENDING) {
                throw new InvalidArgumentException(
                    "Incentive #{$incentive->incentive_no} is already {$incentive->status} and cannot be approved."
                );
            }

            $dealer = Dealer::lockForUpdate()->findOrFail($incentive->dealer_id);

            // Double-check no other credited incentive exists for the same dealer & year
            $alreadyCredited = DealerIncentive::where('dealer_id', $dealer->id)
                ->where('incentive_year', $incentive->incentive_year)
                ->where('status', DealerIncentive::STATUS_CREDITED)
                ->where('id', '!=', $incentive->id)
                ->exists();

            if ($alreadyCredited) {
                throw new InvalidArgumentException(
                    "Dealer {$dealer->name} already received a credited incentive for year {$incentive->incentive_year}."
                );
            }

            $userId = $adminId ?? (auth('admin')->id() ?? auth()->id());
            $amount = (float) $incentive->calculated_amount;
            $beforeBalance = (float) ($dealer->wallet_balance ?? 0.00);
            $afterBalance = round($beforeBalance + $amount, 2);

            // 1. Update Dealer Wallet Balance
            $dealer->wallet_balance = $afterBalance;
            $dealer->save();

            // 2. Log Immutable Non-Cash Credit Transaction (collection_id = null to keep Cash Inflow accurate)
            $ruleLabel = $incentive->incentive_type === DealerIncentive::TYPE_PERCENTAGE
                ? (rtrim(rtrim(number_format((float) $incentive->incentive_value, 2), '0'), '.') . '% of ৳' . number_format((float) $incentive->base_buy_amount, 2))
                : ('Fixed ৳' . number_format((float) $incentive->incentive_value, 2));

            $noteText = "Yearly Incentive ({$incentive->incentive_year}) #{$incentive->incentive_no} [{$ruleLabel}]";
            if (!empty($incentive->note)) {
                $noteText .= " - {$incentive->note}";
            }

            $dwt = DealerWalletTransaction::create([
                'dealer_id'       => $dealer->id,
                'transaction_no'  => DealerWalletTransaction::generateTransactionNo(),
                'collection_id'   => null,
                'dealer_order_id' => null,
                'type'            => 'credit',
                'amount'          => $amount,
                'before_balance'  => $beforeBalance,
                'after_balance'   => $afterBalance,
                'payment_method'  => 'incentive',
                'reference_no'    => $incentive->incentive_no,
                'note'            => $noteText,
                'created_by'      => $userId,
            ]);

            // 3. Preserve existing FIFO auto-settlement for open delivered dealer orders
            $settledOrders = $this->walletService->settleDeliveredOrders($dealer->id, $userId);

            // 4. Mark incentive as credited (immutable)
            $incentive->update([
                'status'                       => DealerIncentive::STATUS_CREDITED,
                'dealer_wallet_transaction_id' => $dwt->id,
                'settled_orders_snapshot'      => $settledOrders,
                'credited_by'                  => $userId,
                'credited_at'                  => now(),
            ]);

            return [
                'incentive'      => $incentive->fresh(['dealer', 'walletTransaction']),
                'transaction'    => $dwt,
                'settled_orders' => $settledOrders,
                'dealer'         => $dealer->fresh(),
            ];
        });
    }

    /**
     * Cancel a Pending incentive (Credited incentives are immutable and cannot be cancelled).
     */
    public function cancelPending(int $incentiveId, ?string $reason = null, ?int $adminId = null): DealerIncentive
    {
        return DB::transaction(function () use ($incentiveId, $reason, $adminId) {
            $incentive = DealerIncentive::lockForUpdate()->findOrFail($incentiveId);

            if ($incentive->status !== DealerIncentive::STATUS_PENDING) {
                throw new InvalidArgumentException(
                    "Only pending incentives can be cancelled. Incentive #{$incentive->incentive_no} is {$incentive->status}."
                );
            }

            $userId = $adminId ?? (auth('admin')->id() ?? auth()->id());

            $incentive->update([
                'status'        => DealerIncentive::STATUS_CANCELLED,
                'cancel_reason' => $reason,
                'cancelled_by'  => $userId,
                'cancelled_at'  => now(),
            ]);

            return $incentive->fresh();
        });
    }
}
