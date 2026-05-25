<?php

namespace App\Services;

use App\Models\Stock\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ProductService
{
    private const CACHE_KEY  = 'products:listing';
    private const CACHE_TTL  = 300; // 5 minutos

    public function listPaginated(int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        // Cache somente da primeira página para simplificar invalidação
        if ($page === 1) {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () use ($perPage) {
                return Product::orderBy('nome')->paginate($perPage);
            });
        }

        return Product::orderBy('nome')->paginate($perPage);
    }

    public function create(array $data): Product
    {
        $product = Product::create([
            'nome'        => $data['nome'],
            'preco_venda' => $data['preco_venda'],
            'custo_medio' => 0,
            'estoque'     => 0,
        ]);

        $this->invalidateCache();

        return $product;
    }

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
