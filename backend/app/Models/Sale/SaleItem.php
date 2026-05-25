<?php

namespace App\Models\Sale;

use App\Models\Stock\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'quantidade',
        'preco_unitario',
        'lucro',
    ];

    protected $casts = [
        'quantidade'     => 'integer',
        'preco_unitario' => 'float',
        'lucro'          => 'float',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
