<?php

namespace App\Services;

use App\Actions\CalculateAverageCost;
use App\Actions\UpdateStock;
use App\Models\Purchase\Purchase;
use App\Models\Purchase\PurchaseItem;
use App\Models\Stock\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private readonly UpdateStock          $updateStock,
        private readonly CalculateAverageCost $calculateAverageCost,
        private readonly ProductService       $productService,
    ) {}

    public function listPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Purchase::with('items.product')
            ->orderByDesc('data_compra')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $totalCompra = array_sum(array_map(
                fn ($item) => (float) $item['preco_unitario'] * (int) $item['quantidade'],
                $data['produtos']
            ));

            $purchase = Purchase::create([
                'fornecedor'  => $data['fornecedor'],
                'data_compra' => now()->toDateString(),
                'total'       => round($totalCompra, 4),
            ]);

            foreach ($data['produtos'] as $item) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail($item['id']);

                $estoqueAnterior = $product->estoque;

                // 1. Atualiza custo médio (antes de alterar o estoque)
                $this->calculateAverageCost->execute(
                    $product,
                    $estoqueAnterior,
                    (int) $item['quantidade'],
                    (float) $item['preco_unitario']
                );

                // 2. Atualiza estoque
                $this->updateStock->execute($product, (int) $item['quantidade']);

                // 3. Cria o item da compra
                PurchaseItem::create([
                    'purchase_id'    => $purchase->id,
                    'product_id'     => $product->id,
                    'quantidade'     => $item['quantidade'],
                    'preco_unitario' => $item['preco_unitario'],
                ]);
            }

            $this->productService->invalidateCache();

            return $purchase->load('items.product');
        });
    }
}
