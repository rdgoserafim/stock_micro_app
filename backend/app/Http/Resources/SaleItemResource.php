<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'product_id'     => $this->product_id,
            'produto'        => new ProductResource($this->whenLoaded('product')),
            'quantidade'     => (int) $this->quantidade,
            'preco_unitario' => (float) $this->preco_unitario,
            'subtotal'       => round((float) $this->preco_unitario * (int) $this->quantidade, 4),
            'lucro'          => (float) $this->lucro,
        ];
    }
}
