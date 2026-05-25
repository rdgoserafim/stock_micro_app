<?php

namespace Tests\Unit\Actions;

use App\Actions\CalculateProfit;
use App\Models\Stock\Product;
use PHPUnit\Framework\TestCase;

class CalculateProfitTest extends TestCase
{
    private CalculateProfit $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new CalculateProfit();
    }

    public function test_calculates_profit_correctly(): void
    {
        $product = new Product();
        $product->custo_medio = 100.00;

        $result = $this->action->execute($product, 150.00, 2);

        // (150 - 100) * 2 = 100
        $this->assertEquals(100.00, $result);
    }

    public function test_calculates_zero_profit_when_price_equals_cost(): void
    {
        $product = new Product();
        $product->custo_medio = 100.00;

        $result = $this->action->execute($product, 100.00, 5);

        $this->assertEquals(0.0, $result);
    }

    public function test_calculates_negative_profit_when_sold_below_cost(): void
    {
        $product = new Product();
        $product->custo_medio = 100.00;

        $result = $this->action->execute($product, 80.00, 3);

        // (80 - 100) * 3 = -60
        $this->assertEquals(-60.00, $result);
    }

    public function test_result_is_rounded_to_four_decimal_places(): void
    {
        $product = new Product();
        $product->custo_medio = 3.3333;

        $result = $this->action->execute($product, 10.00, 1);

        $this->assertEquals(round((10.00 - 3.3333) * 1, 4), $result);
    }

    public function test_profit_for_single_unit(): void
    {
        $product = new Product();
        $product->custo_medio = 50.00;

        $result = $this->action->execute($product, 75.00, 1);

        $this->assertEquals(25.00, $result);
    }

    public function test_profit_scales_linearly_with_quantity(): void
    {
        $product = new Product();
        $product->custo_medio = 10.00;

        $resultOne   = $this->action->execute($product, 20.00, 1);
        $resultTen   = $this->action->execute($product, 20.00, 10);

        $this->assertEquals($resultOne * 10, $resultTen);
    }
}
