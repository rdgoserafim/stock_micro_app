<?php

namespace App\Actions;

use App\Models\Stock\Product;

class CalculateAverageCost
{
    /**
     * Recalcula e salva o custo médio ponderado do produto após uma compra.
     *
     * Fórmula:
     * novo_custo_medio = ((estoque_anterior * custo_medio_anterior) + (quantidade * preco_unitario))
     *                   / (estoque_anterior + quantidade)
     *
     * @param  Product  $product          Produto ANTES da atualização do estoque
     * @param  int      $estoqueAnterior
     * @param  int      $quantidade
     * @param  float    $precoUnitario
     */
    public function execute(
        Product $product,
        int $estoqueAnterior,
        int $quantidade,
        float $precoUnitario
    ): void {
        $totalEstoque = $estoqueAnterior + $quantidade;

        if ($totalEstoque <= 0) {
            return;
        }

        $novoCustoMedio = (
            ($estoqueAnterior * $product->custo_medio) + ($quantidade * $precoUnitario)
        ) / $totalEstoque;

        $product->custo_medio = round($novoCustoMedio, 4);
        $product->save();
    }
}
