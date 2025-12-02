<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\OrderItemResource;

class OrderResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'                => $this->id,
            'order_number'      => $this->order_number,
            'status'            => $this->status,
            'payment_status'    => $this->payment_status,
            'payment_method'    => $this->payment_method,
            'total_amount'      => $this->total_amount,
            'discount_amount'   => $this->discount_amount,
            'final_amount'      => $this->final_amount,
            'shipping_charge'   => $this->shipping_charge,
            'shipping_address'  => $this->shipping_address, // full array
            'billing_address'   => $this->billing_address,  // full array
            'ordered_at'        => $this->ordered_at,
            'paid_at'           => $this->paid_at,
            'dispatched_at'     => $this->dispatched_at,
            'delivered_at'      => $this->delivered_at,
            'cancelled_at'      => $this->cancelled_at,
            'user'              => $this->whenLoaded('user', fn() => [
                'id'    => $this->user?->id,
                'name'  => $this->user?->name,
                'email' => $this->user?->email,
            ]),
            'items'             => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at'        => $this->created_at,
            'updated_at'        => $this->updated_at,
        ];
    }
}

