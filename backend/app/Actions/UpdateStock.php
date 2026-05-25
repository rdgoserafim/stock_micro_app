<?php

namespace App\Actions;

use App\Models\Stock\Product;

class UpdateStock
{
    /**
     * Incrementa ou decrementa o estoque do produto.
     *
     * @param  Product  $product
     * @param  int      $quantity  Positivo para entrada, negativo para saída
     */
    public function execute(Product $product, int $quantity): void
    {
        $product->estoque += $quantity;
        $product->save();
    }
}
