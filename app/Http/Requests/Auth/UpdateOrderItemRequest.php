<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                 => $this->id,
            'order_id'           => $this->order_id,
            'product'            => $this->product,
            'variant'            => $this->variant,
            'quantity'           => $this->quantity,
            'unit_price'         => $this->unit_price,
            'discount'           => $this->discount,
            'total'              => $this->total,
            'meta'               => $this->meta,
            'created_at'         => $this->created_at,
            'updated_at'         => $this->updated_at,
        ];
    }
}
