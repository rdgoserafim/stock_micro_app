<?php

namespace Tests\Unit\Actions;

use App\Actions\UpdateStock;
use App\Models\Stock\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateStockTest extends TestCase
{
    use RefreshDatabase;

    private UpdateStock $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new UpdateStock();
    }

    private function createProduct(int $estoque): Product
    {
        return Product::create([
            'nome'        => 'Produto Estoque',
            'preco_venda' => 10.0,
            'custo_medio' => 5.0,
            'estoque'     => $estoque,
        ]);
    }

    public function test_increments_stock_on_positive_quantity(): void
    {
        $product = $this->createProduct(10);

        $this->action->execute($product, 5);

        $product->refresh();
        $this->assertEquals(15, $product->estoque);
    }

    public function test_decrements_stock_on_negative_quantity(): void
    {
        $product = $this->createProduct(10);

        $this->action->execute($product, -3);

        $product->refresh();
        $this->assertEquals(7, $product->estoque);
    }

    public function test_stock_reaches_zero(): void
    {
        $product = $this->createProduct(5);

        $this->action->execute($product, -5);

        $product->refresh();
        $this->assertEquals(0, $product->estoque);
    }

    public function test_persists_change_in_database(): void
    {
        $product = $this->createProduct(0);

        $this->action->execute($product, 20);

        $this->assertDatabaseHas('products', [
            'id'      => $product->id,
            'estoque' => 20,
        ]);
    }

    public function test_zero_quantity_does_not_change_stock(): void
    {
        $product = $this->createProduct(8);

        $this->action->execute($product, 0);

        $product->refresh();
        $this->assertEquals(8, $product->estoque);
    }
}
