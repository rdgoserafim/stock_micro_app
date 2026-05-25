<?php

namespace Tests\Feature\Purchase;

use App\Models\Stock\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function createProduct(float $custoMedio = 0.0, int $estoque = 0): Product
    {
        return Product::create([
            'nome'        => 'Produto ' . uniqid(),
            'preco_venda' => 100.0,
            'custo_medio' => $custoMedio,
            'estoque'     => $estoque,
        ]);
    }

    // -------------------------------------------------------------------------
    // Listagem
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_list_purchases(): void
    {
        $this->getJson('/api/v1/compras')->assertStatus(401);
    }

    public function test_can_list_purchases_when_authenticated(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/compras');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    // -------------------------------------------------------------------------
    // Criação
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_create_purchase(): void
    {
        $this->postJson('/api/v1/compras', [])->assertStatus(401);
    }

    public function test_can_create_purchase_with_valid_data(): void
    {
        $product = $this->createProduct();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Distribuidora ABC',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 10, 'preco_unitario' => 30.0],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.fornecedor', 'Distribuidora ABC')
            ->assertJsonStructure(['data' => ['id', 'fornecedor', 'data_compra', 'total', 'itens']]);
    }

    public function test_purchase_increments_product_stock(): void
    {
        $product = $this->createProduct(estoque: 5);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor X',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 10, 'preco_unitario' => 20.0],
                ],
            ]);

        $product->refresh();
        $this->assertEquals(15, $product->estoque);
    }

    public function test_purchase_calculates_average_cost_on_first_purchase(): void
    {
        $product = $this->createProduct(custoMedio: 0.0, estoque: 0);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor A',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 10, 'preco_unitario' => 20.0],
                ],
            ]);

        $product->refresh();
        $this->assertEquals(20.0, $product->custo_medio);
    }

    public function test_purchase_recalculates_weighted_average_cost(): void
    {
        // Estoque inicial: 10 unidades a 10.00
        $product = $this->createProduct(custoMedio: 10.0, estoque: 10);

        // Compra: 10 unidades a 20.00 → novo custo = (10*10 + 10*20) / 20 = 15.00
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor B',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 10, 'preco_unitario' => 20.0],
                ],
            ]);

        $product->refresh();
        $this->assertEquals(15.0, $product->custo_medio);
    }

    public function test_purchase_creates_purchase_items_in_database(): void
    {
        $product = $this->createProduct();

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor C',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 5, 'preco_unitario' => 12.50],
                ],
            ]);

        $this->assertDatabaseHas('purchase_items', [
            'product_id'     => $product->id,
            'quantidade'     => 5,
            'preco_unitario' => 12.50,
        ]);
    }

    public function test_purchase_with_multiple_products(): void
    {
        $product1 = $this->createProduct();
        $product2 = $this->createProduct();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor Multi',
                'produtos'   => [
                    ['id' => $product1->id, 'quantidade' => 3, 'preco_unitario' => 10.0],
                    ['id' => $product2->id, 'quantidade' => 7, 'preco_unitario' => 20.0],
                ],
            ]);

        $response->assertStatus(201);

        $product1->refresh();
        $product2->refresh();
        $this->assertEquals(3, $product1->estoque);
        $this->assertEquals(7, $product2->estoque);
    }

    // -------------------------------------------------------------------------
    // Validação
    // -------------------------------------------------------------------------

    public function test_create_purchase_requires_fornecedor(): void
    {
        $product = $this->createProduct();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'produtos' => [
                    ['id' => $product->id, 'quantidade' => 1, 'preco_unitario' => 10.0],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fornecedor']);
    }

    public function test_create_purchase_requires_at_least_one_product(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor',
                'produtos'   => [],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['produtos']);
    }

    public function test_create_purchase_fails_with_nonexistent_product(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor',
                'produtos'   => [
                    ['id' => 9999, 'quantidade' => 1, 'preco_unitario' => 10.0],
                ],
            ]);

        $response->assertStatus(422);
    }

    public function test_create_purchase_requires_positive_quantity(): void
    {
        $product = $this->createProduct();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 0, 'preco_unitario' => 10.0],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['produtos.0.quantidade']);
    }

    public function test_create_purchase_requires_positive_unit_price(): void
    {
        $product = $this->createProduct();

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/compras', [
                'fornecedor' => 'Fornecedor',
                'produtos'   => [
                    ['id' => $product->id, 'quantidade' => 1, 'preco_unitario' => 0],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['produtos.0.preco_unitario']);
    }
}
