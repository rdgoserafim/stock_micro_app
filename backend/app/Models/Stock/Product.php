<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'nome',
        'custo_medio',
        'preco_venda',
        'estoque',
    ];

    protected $casts = [
        'custo_medio'  => 'float',
        'preco_venda'  => 'float',
        'estoque'      => 'integer',
    ];

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(\App\Models\Purchase\PurchaseItem::class, 'product_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(\App\Models\Sale\SaleItem::class, 'product_id');
    }
}
