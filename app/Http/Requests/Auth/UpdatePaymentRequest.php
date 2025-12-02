<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        return [
            'order_id' => 'sometimes|exists:orders,id',
            'amount' => 'sometimes|numeric|min:0',
            'payment_method' => 'sometimes|string',
            'payment_status' => 'sometimes|in:pending,paid,failed,refunded',
            'paid_at' => 'nullable|date',
        ];
    }
}
