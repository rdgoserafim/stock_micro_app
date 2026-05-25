<?php

namespace Tests\Unit\Actions;

use App\Actions\CalculateAverageCost;
use App\Models\Stock\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculateAverageCostTest extends TestCase
{
    use RefreshDatabase;

    private CalculateAverageCost $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new CalculateAverageCost();
    }

    private function createProduct(float $custoMedio, int $estoque): Product
    {
        return Product::create([
            'nome'        => 'Produto Teste',
            'preco_venda' => 100.0,
            'custo_medio' => $custoMedio,
            'estoque'     => $estoque,
        ]);
    }

    public function test_calculates_average_cost_on_first_purchase(): void
    {
        $product = $this->createProduct(custoMedio: 0.0, estoque: 0);

        $this->action->execute($product, estoqueAnterior: 0, quantidade: 10, precoUnitario: 20.0);

        // (0 * 0 + 10 * 20) / 10 = 20
        $product->refresh();
        $this->assertEquals(20.0, $product->custo_medio);
    }

    public function test_recalculates_weighted_average_cost(): void
    {
        $product = $this->createProduct(custoMedio: 10.0, estoque: 10);

        // Comprar 10 unidades a 20 -> (10*10 + 10*20) / 20 = 15
        $this->action->execute($product, estoqueAnterior: 10, quantidade: 10, precoUnitario: 20.0);

        $product->refresh();
        $this->assertEquals(15.0, $product->custo_medio);
    }

    public function test_persists_new_average_cost_in_database(): void
    {
        $product = $this->createProduct(custoMedio: 0.0, estoque: 0);

        $this->action->execute($product, estoqueAnterior: 0, quantidade: 5, precoUnitario: 40.0);

        $this->assertDatabaseHas('products', [
            'id'          => $product->id,
            'custo_medio' => 40.0,
        ]);
    }

    public function test_does_not_update_when_total_stock_is_zero(): void
    {
        $product = $this->createProduct(custoMedio: 50.0, estoque: 0);

        // quantidade = 0 e estoqueAnterior = 0 → total = 0 → deve ignorar
        $this->action->execute($product, estoqueAnterior: 0, quantidade: 0, precoUnitario: 99.0);

        $product->refresh();
        $this->assertEquals(50.0, $product->custo_medio);
    }

    public function test_result_is_rounded_to_four_decimal_places(): void
    {
        $product = $this->createProduct(custoMedio: 10.0, estoque: 3);

        // (3*10 + 1*11) / 4 = 41/4 = 10.25
        $this->action->execute($product, estoqueAnterior: 3, quantidade: 1, precoUnitario: 11.0);

        $product->refresh();
        $this->assertEquals(10.25, $product->custo_medio);
    }

    public function test_large_purchase_weights_correctly(): void
    {
        // 100 unidades a 5.00, depois 1 unidade a 105.00
        // novo custo = (100*5 + 1*105) / 101 = 605/101 ≈ 5.9901
        $product = $this->createProduct(custoMedio: 5.0, estoque: 100);

        $this->action->execute($product, estoqueAnterior: 100, quantidade: 1, precoUnitario: 105.0);

        $product->refresh();
        $expected = round((100 * 5.0 + 1 * 105.0) / 101, 4);
        $this->assertEquals($expected, $product->custo_medio);
    }
}
