<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'code' => 'sometimes|string|unique:coupons,code,' . $id,

            'type' => 'sometimes|in:percentage,amount,free_shipping',

            'value' => 'sometimes|numeric|min:0',

            'min_order_value' => 'sometimes|numeric|min:0',
            'max_discount' => 'sometimes|numeric|min:0',

            'usage_limit' => 'sometimes|integer|min:1',
            'usage_limit_per_user' => 'sometimes|integer|min:1',

            'is_active' => 'sometimes|boolean',

            'starts_at' => 'sometimes|date',
            'expires_at' => 'sometimes|date|after_or_equal:starts_at',
        ];
    }
}
