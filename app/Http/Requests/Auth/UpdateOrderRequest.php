<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // adjust if using policies
    }

    public function rules(): array
    {
        return [
            'user_id'          => 'nullable|exists:users,id',
            'coupon_id'        => 'nullable|exists:coupons,id',
            'total_amount'     => 'nullable|numeric|min:0',
            'discount_amount'  => 'nullable|numeric|min:0',
            'final_amount'     => 'nullable|numeric|min:0',
            'shipping_charge'  => 'nullable|numeric|min:0',
            'status'           => 'nullable|in:pending,processing,shipped,in_transit,delivered,cancelled,returned',
            'payment_status'   => 'nullable|in:pending,paid,failed,refunded',
            'payment_method'   => 'nullable|in:cod,upi,card,netbanking,wallet',
            'shipping_address' => 'nullable|array',
            'billing_address'  => 'nullable|array',
            'ordered_at'       => 'nullable|date',
            'delivered_at'     => 'nullable|date',
            'cancelled_at'     => 'nullable|date',
        ];
    }
}
