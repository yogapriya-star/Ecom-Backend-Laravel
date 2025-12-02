<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderStatusLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'to_status' => 'required|string|in:pending,processing,shipped,in_transit,delivered,cancelled,returned',
            'note'      => 'nullable|string|max:1000',
        ];
    }
}
