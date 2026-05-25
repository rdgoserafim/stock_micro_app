<?php

namespace Tests\Feature\Dashboard;

use App\Models\Sale\Sale;
use App\Models\Stock\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $this->getJson('/api/v1/dashboard')->assertStatus(401);
    }

    public function test_dashboard_returns_correct_structure(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'vendas'  => ['total_vendas', 'receita_total', 'lucro_total'],
                    'estoque' => ['quantidade_total', 'valor_total'],
                    'ultimas_vendas',
                ],
            ]);
    }

    public function test_dashboard_returns_zero_when_no_data(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.vendas.total_vendas', 0)
            ->assertJsonPath('data.vendas.receita_total', 0)
            ->assertJsonPath('data.vendas.lucro_total', 0)
            ->assertJsonPath('data.estoque.quantidade_total', 0)
            ->assertJsonPath('data.estoque.valor_total', 0);
    }

    public function test_dashboard_counts_sales_correctly(): void
    {
        Sale::create(['cliente' => 'A', 'data_venda' => now(), 'total' => 100.0, 'lucro' => 50.0]);
        Sale::create(['cliente' => 'B', 'data_venda' => now(), 'total' => 200.0, 'lucro' => 80.0]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.vendas.total_vendas', 2)
            ->assertJsonPath('data.vendas.receita_total', 300)
            ->assertJsonPath('data.vendas.lucro_total', 130);
    }

    public function test_dashboard_does_not_count_cancelled_sales(): void
    {
        Sale::create(['cliente' => 'Ativa', 'data_venda' => now(), 'total' => 100.0, 'lucro' => 50.0]);

        $cancelada = Sale::create(['cliente' => 'Cancelada', 'data_venda' => now(), 'total' => 200.0, 'lucro' => 90.0]);
        $cancelada->delete(); // soft delete

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.vendas.total_vendas', 1)
            ->assertJsonPath('data.vendas.receita_total', 100);
    }

    public function test_dashboard_calculates_stock_quantity_and_value(): void
    {
        // P1: estoque=10, custo_medio=5 → valor=50
        // P2: estoque=5,  custo_medio=8 → valor=40
        // total qty=15, total valor=90
        Product::create(['nome' => 'P1', 'preco_venda' => 10, 'custo_medio' => 5.0, 'estoque' => 10]);
        Product::create(['nome' => 'P2', 'preco_venda' => 20, 'custo_medio' => 8.0, 'estoque' => 5]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.estoque.quantidade_total', 15)
            ->assertJsonPath('data.estoque.valor_total', 90);
    }

    public function test_dashboard_returns_last_10_sales(): void
    {
        // Cria 12 vendas
        for ($i = 1; $i <= 12; $i++) {
            Sale::create([
                'cliente'    => "Cliente $i",
                'data_venda' => now(),
                'total'      => 100.0,
                'lucro'      => 50.0,
            ]);
        }

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk();

        $ultimasVendas = $response->json('data.ultimas_vendas');
        $this->assertCount(10, $ultimasVendas);
    }

    public function test_last_sales_have_expected_fields(): void
    {
        Sale::create(['cliente' => 'Ana', 'data_venda' => now(), 'total' => 150.0, 'lucro' => 75.0]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'ultimas_vendas' => [
                        ['id', 'cliente', 'data_venda', 'total', 'lucro'],
                    ],
                ],
            ]);
    }
}
