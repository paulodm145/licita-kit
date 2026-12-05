<?php

namespace Tests\Unit\Modules\Insight;

use App\Modules\Insight\Bidding\BidRangeCalculator;
use App\Modules\Insight\Bidding\ObjectType;
use PHPUnit\Framework\TestCase;

class BidRangeCalculatorTest extends TestCase
{
    private BidRangeCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new BidRangeCalculator;
    }

    public function test_services_use_fifty_percent_and_classify_zones(): void
    {
        // Estimado 100 mil; custo 40 mil com 10% de margem = piso de custo 44 mil.
        $range = $this->calculator->calculate(100000, ObjectType::GoodsAndServices, cost: 40000, minMargin: 0.10);

        $this->assertSame(50000.0, $range['legal_floor']);
        $this->assertSame(44000.0, $range['cost_floor']);
        $this->assertSame(50000.0, $range['safe_minimum_bid']);
        $this->assertSame(44000.0, $range['aggressive_minimum_bid']);
        $this->assertTrue($range['needs_exequibility_kit']);

        $zone = fn (float $bid) => $this->calculator->classify($bid, 100000, 50000, 44000)['zone'];
        $this->assertSame('verde', $zone(60000));
        $this->assertSame('amarela', $zone(45000));
        $this->assertSame('vermelha', $zone(43000));
        $this->assertSame('acima_do_estimado', $zone(100001));
    }

    public function test_engineering_uses_seventy_five_percent(): void
    {
        $range = $this->calculator->calculate(200000, ObjectType::Engineering, cost: 100000);

        $this->assertSame(150000.0, $range['legal_floor']);
        $this->assertSame(150000.0, $range['safe_minimum_bid']);
    }

    public function test_edital_threshold_overrides_the_default(): void
    {
        $range = $this->calculator->calculate(100000, ObjectType::GoodsAndServices, cost: 10000, threshold: 0.70);

        $this->assertSame(70000.0, $range['legal_floor']);
    }

    public function test_secret_budget_only_uses_cost(): void
    {
        $range = $this->calculator->calculate(null, ObjectType::GoodsAndServices, cost: 30000, minMargin: 0.2, bid: 35000);

        $this->assertNull($range['legal_floor']);
        $this->assertSame(36000.0, $range['safe_minimum_bid']);
        $this->assertSame('vermelha', $range['bid']['zone']);
        $this->assertFalse($range['needs_exequibility_kit']);
    }

    public function test_flags_cost_above_the_estimate(): void
    {
        $range = $this->calculator->calculate(50000, ObjectType::GoodsAndServices, cost: 60000);

        $this->assertTrue($range['cost_above_estimate']);
    }
}
