<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'                => $this->id,
            'order_number'      => $this->order_number,
            'user'              => new UserResource($this->whenLoaded('user')),

            'coupon'            => new CouponResource($this->whenLoaded('coupon')),

            'shipping_address'  => $this->shipping_address_snapshot,
            'billing_address'   => $this->billing_address_snapshot,

            'payment_method'    => $this->payment_method,
            'payment_status'    => $this->payment_status,

            'total_amount'      => $this->total_amount,
            'discount_amount'   => $this->discount_amount,
            'final_amount'      => $this->final_amount,

            'status'            => $this->status,
            'ordered_at'        => $this->ordered_at,

            'items'             => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
