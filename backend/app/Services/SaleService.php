<?php

namespace App\Services;

use App\Actions\CalculateProfit;
use App\Actions\UpdateStock;
use App\Models\Sale\Sale;
use App\Models\Sale\SaleItem;
use App\Models\Stock\Product;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        private readonly UpdateStock     $updateStock,
        private readonly CalculateProfit $calculateProfit,
        private readonly ProductService  $productService,
    ) {}

    public function listPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Sale::with('items.product')
            ->orderByDesc('data_venda')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $totalVenda  = 0;
            $lucroTotal  = 0;
            $itensParaSalvar = [];

            foreach ($data['produtos'] as $item) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail($item['id']);

                // 1. Valida estoque suficiente
                if ($product->estoque < (int) $item['quantidade']) {
                    throw new HttpResponseException(
                        response()->json([
                            'message' => "Estoque insuficiente para o produto {$product->nome}.",
                        ], 422)
                    );
                }

                $lucroItem = $this->calculateProfit->execute(
                    $product,
                    (float) $item['preco_unitario'],
                    (int) $item['quantidade']
                );

                $subtotal    = (float) $item['preco_unitario'] * (int) $item['quantidade'];
                $totalVenda += $subtotal;
                $lucroTotal += $lucroItem;

                // 2. Baixa estoque
                $this->updateStock->execute($product, -(int) $item['quantidade']);

                $itensParaSalvar[] = [
                    'product_id'     => $product->id,
                    'quantidade'     => $item['quantidade'],
                    'preco_unitario' => $item['preco_unitario'],
                    'lucro'          => $lucroItem,
                ];
            }

            // 3. Persiste a venda
            $sale = Sale::create([
                'cliente'    => $data['cliente'],
                'data_venda' => now()->toDateString(),
                'total'      => round($totalVenda, 4),
                'lucro'      => round($lucroTotal, 4),
            ]);

            foreach ($itensParaSalvar as $itemData) {
                SaleItem::create(array_merge(['sale_id' => $sale->id], $itemData));
            }

            $this->productService->invalidateCache();

            return $sale->load('items.product');
        });
    }

    public function cancel(int $id): void
    {
        DB::transaction(function () use ($id) {
            /** @var Sale $sale */
            $sale = Sale::withTrashed()->with('items')->lockForUpdate()->findOrFail($id);

            if ($sale->trashed()) {
                abort(404, 'Venda não encontrada.');
            }

            foreach ($sale->items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                $this->updateStock->execute($product, $item->quantidade);
            }

            $this->productService->invalidateCache();

            $sale->delete(); // soft delete
        });
    }
}
