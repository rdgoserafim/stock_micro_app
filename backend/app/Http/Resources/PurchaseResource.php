<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = $this->items->sum(
            fn ($item) => (float) $item->preco_unitario * (int) $item->quantidade
        );

        return [
            'id'          => $this->id,
            'fornecedor'  => $this->fornecedor,
            'data_compra' => $this->data_compra?->format('Y-m-d'),
            'total'       => round($total, 4),
            'itens'       => PurchaseItemResource::collection($this->whenLoaded('items')),
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}
