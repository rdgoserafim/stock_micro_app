<?php

namespace Database\Seeders;

use App\Models\Stock\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['nome' => 'Notebook Dell Inspiron',    'preco_venda' => 3500.00],
            ['nome' => 'Mouse Logitech MX Master',  'preco_venda' => 450.00],
            ['nome' => 'Teclado Mecânico Keychron', 'preco_venda' => 650.00],
            ['nome' => 'Monitor LG 27"',             'preco_venda' => 1800.00],
            ['nome' => 'Headset Sony WH-1000XM5',   'preco_venda' => 1200.00],
        ];

        foreach ($products as $product) {
            Product::create([
                'nome'        => $product['nome'],
                'preco_venda' => $product['preco_venda'],
                'custo_medio' => 0,
                'estoque'     => 0,
            ]);
        }
    }
}
