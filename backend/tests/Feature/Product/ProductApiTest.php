<?php

namespace Tests\Feature\Product;

use App\Models\Stock\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    // -------------------------------------------------------------------------
    // Listagem
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_list_products(): void
    {
        $this->getJson('/api/v1/produtos')->assertStatus(401);
    }

    public function test_can_list_products_when_authenticated(): void
    {
        Product::create([
            'nome'        => 'Teclado Mecânico',
            'preco_venda' => 199.90,
            'custo_medio' => 0,
            'estoque'     => 0,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/produtos');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['id', 'nome', 'custo_medio', 'preco_venda', 'estoque'],
                ],
            ]);
    }

    public function test_products_are_returned_in_alphabetical_order(): void
    {
        Product::create(['nome' => 'Zebra',  'preco_venda' => 10, 'custo_medio' => 0, 'estoque' => 0]);
        Product::create(['nome' => 'Abacate', 'preco_venda' => 10, 'custo_medio' => 0, 'estoque' => 0]);
        Product::create(['nome' => 'Mouse',  'preco_venda' => 10, 'custo_medio' => 0, 'estoque' => 0]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/produtos');

        $response->assertOk();

        $nomes = collect($response->json('data'))->pluck('nome')->toArray();
        $this->assertEquals(['Abacate', 'Mouse', 'Zebra'], $nomes);
    }

    public function test_product_listing_is_paginated(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/produtos');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total']]);
    }

    // -------------------------------------------------------------------------
    // Criação
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_create_product(): void
    {
        $this->postJson('/api/v1/produtos', [
            'nome'        => 'Produto Teste',
            'preco_venda' => 10.0,
        ])->assertStatus(401);
    }

    public function test_can_create_product_with_valid_data(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', [
                'nome'        => 'Monitor Ultrawide',
                'preco_venda' => 1500.00,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.nome', 'Monitor Ultrawide')
            ->assertJsonPath('data.preco_venda', 1500)
            ->assertJsonPath('data.estoque', 0)
            ->assertJsonPath('data.custo_medio', 0);
    }

    public function test_new_product_is_persisted_in_database(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', [
                'nome'        => 'SSD 1TB',
                'preco_venda' => 350.0,
            ]);

        $this->assertDatabaseHas('products', [
            'nome'        => 'SSD 1TB',
            'preco_venda' => 350.0,
            'estoque'     => 0,
            'custo_medio' => 0,
        ]);
    }

    public function test_create_product_requires_nome(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', ['preco_venda' => 10.0]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nome']);
    }

    public function test_create_product_requires_preco_venda(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', ['nome' => 'Produto Sem Preço']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['preco_venda']);
    }

    public function test_nome_must_have_at_least_3_characters(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', [
                'nome'        => 'AB',
                'preco_venda' => 10.0,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nome']);
    }

    public function test_preco_venda_must_be_greater_than_zero(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', [
                'nome'        => 'Produto Zero',
                'preco_venda' => 0,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['preco_venda']);
    }

    public function test_preco_venda_must_be_numeric(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/produtos', [
                'nome'        => 'Produto Texto',
                'preco_venda' => 'nao-e-numero',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['preco_venda']);
    }
}
