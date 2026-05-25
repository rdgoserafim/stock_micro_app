<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'cliente'    => $this->cliente,
            'data_venda' => $this->data_venda?->format('Y-m-d'),
            'total'      => (float) $this->total,
            'lucro'      => (float) $this->lucro,
            'itens'      => SaleItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
