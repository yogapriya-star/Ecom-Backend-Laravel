<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCouponUserRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        return [
            'user_id' => 'sometimes|exists:users,id',
            'coupon_id' => 'sometimes|exists:coupons,id',
            'order_id' => 'nullable|exists:orders,id',
            'used_at' => 'nullable|date',
        ];
    }
}
