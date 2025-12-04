<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => 'required|string|unique:coupons,code',

            'type' => 'required|in:percentage,amount,free_shipping',

            'value' => 'required|numeric|min:0',

            'min_order_value' => 'nullable|numeric|min:0',

            'max_discount' => 'nullable|numeric|min:0',

            'usage_limit' => 'nullable|integer|min:1',
            'usage_limit_per_user' => 'nullable|integer|min:1',

            'is_active' => 'boolean',

            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
        ];
    }
}
