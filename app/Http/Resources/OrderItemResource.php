<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'                  => $this->id,
            'order_id'            => $this->order_id,
            'product'             => $this->product ? ['id' => $this->product->id, 'title' => $this->product->title] : null,
            'variant'             => $this->variant ? ['id' => $this->variant->id, 'name' => $this->variant->name] : null,
            'quantity'            => $this->quantity,
            'unit_price'          => $this->unit_price,
            'discount'            => $this->discount,
            'total'               => $this->total,
            'meta'                => $this->meta,
            'created_at'          => $this->created_at,
            'updated_at'          => $this->updated_at,
        ];
    }
}
