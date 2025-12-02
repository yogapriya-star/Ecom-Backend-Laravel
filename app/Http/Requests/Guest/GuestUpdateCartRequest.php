<?php

namespace App\Http\Requests\Guest;

use Illuminate\Foundation\Http\FormRequest;

class GuestUpdateCartRequest extends FormRequest
{
    public function authorize() { return true; }

    public function rules()
    {
        return [
            'quantity' => 'required|integer|min:1',
        ];
    }
}
