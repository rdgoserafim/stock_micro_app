<?php

namespace Tests\Feature\Sale;

use App\Models\Sale\Sale;
use App\Models\Sale\SaleItem;
use App\Models\Stock\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleApiTest extends TestCase
{
    use RefreshDatabase;

    private User    $user;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->product = Product::create([
            'nome'        => 'Produto Teste',
            'preco_venda' => 100.0,
            'custo_medio' => 50.0,
            'estoque'     => 20,
        ]);
    }

    // -------------------------------------------------------------------------
    // Listagem
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_list_sales(): void
    {
        $this->getJson('/api/v1/vendas')->assertStatus(401);
    }

    public function test_can_list_sales_when_authenticated(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/vendas');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    // -------------------------------------------------------------------------
    // Criação
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_create_sale(): void
    {
        $this->postJson('/api/v1/vendas', [])->assertStatus(401);
    }

    public function test_can_create_sale_with_valid_data(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'João Silva',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 5, 'preco_unitario' => 100.0],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.cliente', 'João Silva')
            ->assertJsonStructure(['data' => ['id', 'cliente', 'data_venda', 'total', 'lucro', 'itens']]);
    }

    public function test_sale_decrements_product_stock(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Maria',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 5, 'preco_unitario' => 100.0],
                ],
            ]);

        $this->product->refresh();
        $this->assertEquals(15, $this->product->estoque);
    }

    public function test_sale_calculates_total_correctly(): void
    {
        // 5 unidades × 100.00 = 500.00
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente A',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 5, 'preco_unitario' => 100.0],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total', 500);
    }

    public function test_sale_calculates_profit_correctly(): void
    {
        // custo_medio = 50, preco = 100, qty = 5 → lucro = (100-50)*5 = 250
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente B',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 5, 'preco_unitario' => 100.0],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.lucro', 250);
    }

    public function test_sale_with_multiple_products_sums_total_and_profit(): void
    {
        $product2 = Product::create([
            'nome'        => 'Produto 2',
            'preco_venda' => 50.0,
            'custo_medio' => 20.0,
            'estoque'     => 10,
        ]);

        // P1: 2 × 100 = 200, lucro = (100-50)*2 = 100
        // P2: 3 × 50  = 150, lucro = (50-20)*3  = 90
        // total = 350, lucro = 190
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente Multi',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 2, 'preco_unitario' => 100.0],
                    ['id' => $product2->id,       'quantidade' => 3, 'preco_unitario' => 50.0],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.total', 350)
            ->assertJsonPath('data.lucro', 190);
    }

    public function test_sale_creates_sale_items_in_database(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente DB',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 2, 'preco_unitario' => 100.0],
                ],
            ]);

        $this->assertDatabaseHas('sale_items', [
            'product_id'     => $this->product->id,
            'quantidade'     => 2,
            'preco_unitario' => 100.0,
        ]);
    }

    // -------------------------------------------------------------------------
    // Estoque insuficiente
    // -------------------------------------------------------------------------

    public function test_sale_fails_when_stock_is_insufficient(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente Guloso',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 100, 'preco_unitario' => 100.0],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => "Estoque insuficiente para o produto {$this->product->nome}.",
            ]);
    }

    public function test_stock_is_not_changed_when_sale_fails_due_to_insufficient_stock(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente Falho',
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 100, 'preco_unitario' => 100.0],
                ],
            ]);

        $this->product->refresh();
        $this->assertEquals(20, $this->product->estoque);
    }

    // -------------------------------------------------------------------------
    // Validação de entrada
    // -------------------------------------------------------------------------

    public function test_create_sale_requires_cliente(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'produtos' => [
                    ['id' => $this->product->id, 'quantidade' => 1, 'preco_unitario' => 100.0],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cliente']);
    }

    public function test_create_sale_requires_at_least_one_product(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente Vazio',
                'produtos' => [],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['produtos']);
    }

    public function test_create_sale_fails_with_nonexistent_product(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/vendas', [
                'cliente'  => 'Cliente',
                'produtos' => [
                    ['id' => 9999, 'quantidade' => 1, 'preco_unitario' => 10.0],
                ],
            ]);

        $response->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // Cancelamento
    // -------------------------------------------------------------------------

    public function test_can_cancel_sale_and_restores_stock(): void
    {
        // Simula venda já existente
        $sale = Sale::create([
            'cliente'    => 'Cliente Cancel',
            'data_venda' => now()->toDateString(),
            'total'      => 300.0,
            'lucro'      => 150.0,
        ]);

        SaleItem::create([
            'sale_id'        => $sale->id,
            'product_id'     => $this->product->id,
            'quantidade'     => 3,
            'preco_unitario' => 100.0,
            'lucro'          => 150.0,
        ]);

        // Ajusta estoque como se a venda já tivesse baixado
        $this->product->update(['estoque' => 17]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/vendas/{$sale->id}");

        $response->assertOk()
            ->assertJson(['message' => 'Venda cancelada com sucesso.']);

        // Estoque deve voltar para 20 (17 + 3)
        $this->product->refresh();
        $this->assertEquals(20, $this->product->estoque);
    }

    public function test_cancelled_sale_is_soft_deleted(): void
    {
        $sale = Sale::create([
            'cliente'    => 'Cliente SoftDel',
            'data_venda' => now()->toDateString(),
            'total'      => 100.0,
            'lucro'      => 50.0,
        ]);

        SaleItem::create([
            'sale_id'        => $sale->id,
            'product_id'     => $this->product->id,
            'quantidade'     => 1,
            'preco_unitario' => 100.0,
            'lucro'          => 50.0,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/vendas/{$sale->id}");

        $this->assertSoftDeleted('sales', ['id' => $sale->id]);
    }

    public function test_cancelled_sale_does_not_appear_in_listing(): void
    {
        $sale = Sale::create([
            'cliente'    => 'Cliente Removido',
            'data_venda' => now()->toDateString(),
            'total'      => 100.0,
            'lucro'      => 50.0,
        ]);

        SaleItem::create([
            'sale_id'        => $sale->id,
            'product_id'     => $this->product->id,
            'quantidade'     => 1,
            'preco_unitario' => 100.0,
            'lucro'          => 50.0,
        ]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson("/api/v1/vendas/{$sale->id}");

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/vendas');

        $ids = collect($response->json('data'))->pluck('id')->toArray();
        $this->assertNotContains($sale->id, $ids);
    }

    public function test_cancel_nonexistent_sale_returns_404(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson('/api/v1/vendas/9999');

        $response->assertStatus(404);
    }

    public function test_unauthenticated_user_cannot_cancel_sale(): void
    {
        $this->deleteJson('/api/v1/vendas/1')->assertStatus(401);
    }
}
