<?php

namespace Tests\Unit;

use App\Services\PromotionalDiscountService;
use PHPUnit\Framework\TestCase;

class PromotionalDiscountServiceTest extends TestCase
{
    public function test_scale_amounts_preserve_header_total(): void
    {
        $service = new PromotionalDiscountService();
        $scaled = $service->scaleAmountsToTotal([10, 20, 30], 45);

        $this->assertEquals(45.0, round(array_sum($scaled), 2));
        $this->assertCount(3, $scaled);
    }

    public function test_out_of_range_qty_gets_zero_when_allocating_zero_header(): void
    {
        $service = new PromotionalDiscountService();
        $lines = $service->allocateHeaderToLines([
            ['product_id' => 1, 'qty' => 2, 'price' => 100],
        ], 0);

        $this->assertSame([0.0], $lines);
    }
}
