<?php

use App\Models\DealerOrder;
use App\Models\DraftOrder;
use App\Models\PosOrder;
use App\Services\PromotionalDiscountService;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dealer_order_items') && ! Schema::hasColumn('dealer_order_items', 'promotional_discount')) {
            Schema::table('dealer_order_items', function (Blueprint $table) {
                $table->decimal('promotional_discount', 12, 2)->default(0)->after('total');
            });
        }

        if (Schema::hasTable('draft_order_items') && ! Schema::hasColumn('draft_order_items', 'promotional_discount')) {
            Schema::table('draft_order_items', function (Blueprint $table) {
                $table->decimal('promotional_discount', 15, 2)->default(0)->after('total');
            });
        }

        if (Schema::hasTable('pos_order_items') && ! Schema::hasColumn('pos_order_items', 'promotional_discount')) {
            Schema::table('pos_order_items', function (Blueprint $table) {
                $table->decimal('promotional_discount', 12, 2)->default(0)->after('discount');
            });
        }

        $this->backfillLineDiscounts();
    }

    public function down(): void
    {
        if (Schema::hasTable('dealer_order_items') && Schema::hasColumn('dealer_order_items', 'promotional_discount')) {
            Schema::table('dealer_order_items', function (Blueprint $table) {
                $table->dropColumn('promotional_discount');
            });
        }

        if (Schema::hasTable('draft_order_items') && Schema::hasColumn('draft_order_items', 'promotional_discount')) {
            Schema::table('draft_order_items', function (Blueprint $table) {
                $table->dropColumn('promotional_discount');
            });
        }

        if (Schema::hasTable('pos_order_items') && Schema::hasColumn('pos_order_items', 'promotional_discount')) {
            Schema::table('pos_order_items', function (Blueprint $table) {
                $table->dropColumn('promotional_discount');
            });
        }
    }

    protected function backfillLineDiscounts(): void
    {
        $service = app(PromotionalDiscountService::class);

        DealerOrder::query()->with('items')->chunkById(100, function ($orders) use ($service) {
            foreach ($orders as $order) {
                $this->assignLines(
                    $service,
                    $order->items,
                    (float) ($order->promotional_discount ?? 0),
                    $order->order_date ? Carbon::parse($order->order_date) : optional($order->created_at)->copy(),
                    'qty',
                    'price'
                );
            }
        });

        DraftOrder::query()->with('items')->chunkById(100, function ($orders) use ($service) {
            foreach ($orders as $order) {
                $this->assignLines(
                    $service,
                    $order->items,
                    (float) ($order->promotional_discount ?? 0),
                    optional($order->created_at)->copy(),
                    'qty',
                    'unit_price'
                );
            }
        });

        PosOrder::query()->with('items')->chunkById(100, function ($orders) use ($service) {
            foreach ($orders as $order) {
                $this->assignLines(
                    $service,
                    $order->items,
                    (float) ($order->promotional_discount ?? 0),
                    $order->order_date ? Carbon::parse($order->order_date) : optional($order->created_at)->copy(),
                    'quantity',
                    'unit_price'
                );
            }
        });
    }

    protected function assignLines(
        PromotionalDiscountService $service,
        $items,
        float $headerTotal,
        ?Carbon $date,
        string $qtyKey,
        string $priceKey
    ): void {
        if ($items->isEmpty()) {
            return;
        }

        $payload = $items->map(function ($item) use ($qtyKey, $priceKey) {
            return [
                'product_id' => $item->product_id,
                'qty' => (int) ($item->{$qtyKey} ?? 0),
                'price' => (float) ($item->{$priceKey} ?? 0),
            ];
        })->values()->all();

        $allocated = $service->allocateHeaderToLines($payload, $headerTotal, $date);

        foreach ($items->values() as $i => $item) {
            $item->forceFill([
                'promotional_discount' => (float) ($allocated[$i] ?? 0),
            ])->save();
        }
    }
};
