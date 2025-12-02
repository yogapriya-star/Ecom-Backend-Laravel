<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class StoreCouponUserRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        return [
            'user_id' => 'required|exists:users,id',
            'coupon_id' => 'required|exists:coupons,id',
            'order_id' => 'nullable|exists:orders,id',
            'used_at' => 'nullable|date',
        ];
    }
}
