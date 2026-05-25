<?php

namespace App\Models\Sale;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'cliente',
        'data_venda',
        'total',
        'lucro',
    ];

    protected $casts = [
        'data_venda' => 'date',
        'total'      => 'float',
        'lucro'      => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
