<?php

namespace App\Actions;

use App\Models\Stock\Product;

class CalculateProfit
{
    /**
     * Calcula o lucro de um item de venda.
     *
     * lucro_item = (preco_unitario - custo_medio) * quantidade
     *
     * @param  Product  $product
     * @param  float    $precoUnitario
     * @param  int      $quantidade
     * @return float
     */
    public function execute(Product $product, float $precoUnitario, int $quantidade): float
    {
        return round(($precoUnitario - $product->custo_medio) * $quantidade, 4);
    }
}
