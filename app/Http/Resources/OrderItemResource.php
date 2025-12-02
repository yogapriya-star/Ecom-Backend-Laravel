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
            'product_id'          => $this->product_id,
            'product_variant_id'  => $this->product_variant_id,
            'quantity'            => $this->quantity,
            'unit_price'          => $this->unit_price,
            'discount'            => $this->discount,
            'total'               => $this->total,
            'meta'                => $this->meta,
            'product'             => $this->whenLoaded('product', fn() => [
                'id'       => $this->product?->id,
                'title'    => $this->product?->title,
                'sku'      => $this->product?->sku,
                'price'    => $this->product?->price,
            ]),
            'variant'             => $this->whenLoaded('variant', fn() => [
                'id'       => $this->variant?->id,
                'sku'      => $this->variant?->sku,
                'color'    => $this->variant?->color,
                'size'     => $this->variant?->size,
            ]),
            'created_at'          => $this->created_at,
            'updated_at'          => $this->updated_at,
        ];
    }
}

