<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'               => 'nullable|exists:users,id',
            'shipping_address_id'   => 'required|exists:addresses,id',
            'billing_address_id'    => 'required|exists:addresses,id',

            'payment_method'        => 'required|string|in:cod,online',

            'coupon_id'             => 'nullable|exists:coupons,id',

            'items'                 => 'required|array|min:1',
            'items.*.product_id'            => 'required|exists:products,id',
            'items.*.product_variant_id'    => 'nullable|exists:product_variants,id',
            'items.*.quantity'              => 'required|integer|min:1',

            'items.*.discount'              => 'nullable|numeric|min:0',
        ];
    }
}
