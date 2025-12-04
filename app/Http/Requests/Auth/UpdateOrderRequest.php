<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shipping_address_id'   => 'sometimes|exists:addresses,id',
            'billing_address_id'    => 'sometimes|exists:addresses,id',

            'status'                => 'sometimes|string|in:pending,processing,shipped,delivered,cancelled',
            'payment_status'        => 'sometimes|string|in:pending,paid,failed,refunded',

            'coupon_id'             => 'sometimes|nullable|exists:coupons,id',

            'items'                 => 'sometimes|array',

            'items.*.id'                    => 'sometimes|exists:order_items,id',
            'items.*.product_id'            => 'sometimes|exists:products,id',
            'items.*.product_variant_id'    => 'sometimes|exists:product_variants,id',
            'items.*.quantity'              => 'sometimes|integer|min:1',
            'items.*.discount'              => 'sometimes|numeric|min:0',
        ];
    }

}
