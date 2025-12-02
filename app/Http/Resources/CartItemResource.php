<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user' => $this->user,
            'product' => $this->product,
            'product_variant' => $this->productVariant,
            'quantity' => $this->quantity,
        ];
    }
}
