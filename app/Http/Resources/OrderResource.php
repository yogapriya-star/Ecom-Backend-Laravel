<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,

            // User info
            'user' => [
                'id' => $this->user->id,
                'full_name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
                'is_active' => $this->user->is_active,
                'role' => $this->user->role,
                'email_verified' => $this->user->email_verified_at ? true : false,
                'created_at' => $this->user->created_at,
            ],

            // Coupon info
            'coupon' => $this->when($this->coupon, function () {
                return [
                    'id' => $this->coupon->id,
                    'code' => $this->coupon->code,
                    'type' => $this->coupon->type,
                    'value' => $this->coupon->value,
                    'max_discount' => $this->coupon->max_discount,
                    'min_purchase' => $this->coupon->min_purchase,
                    'starts_at' => $this->coupon->starts_at,
                    'expires_at' => $this->coupon->expires_at,
                ];
            }),

            // Shipping address snapshot
            'shipping_address' => $this->shipping_address_snapshot,

            // Billing address snapshot
            'billing_address' => $this->billing_address_snapshot,

            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'total_amount' => $this->total_amount,
            'discount_amount' => $this->discount_amount,
            'final_amount' => $this->final_amount,
            'status' => $this->status,
            'ordered_at' => $this->ordered_at,

            // Order items
            'items' => $this->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'order_id' => $item->order_id,
                    'product' => [
                        'id' => $item->product_id,
                        'title' => $item->meta['title'] ?? $item->product->name ?? null,
                        'sku' => $item->meta['sku'] ?? $item->product->sku ?? null,
                    ],
                    'variant' => [
                        'id' => $item->product_variant_id,
                        'name' => $item->variant->variant_label ?? $item->variant->name ?? null,
                    ],
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount' => $item->discount,
                    'total' => $item->total,
                    'meta' => $item->meta,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            }),

            // Status logs
            'status_logs' => $this->statusLogs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'from_status' => $log->from_status,
                    'to_status' => $log->to_status,
                    'note' => $log->note,
                    'changed_by' => $log->changed_by,
                    'user_name' => $log->user_name,
                    'created_at' => $log->created_at,
                ];
            }),
        ];
    }
}
