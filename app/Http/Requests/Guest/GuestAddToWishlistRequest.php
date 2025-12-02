<?php

namespace App\Http\Requests\Guest;

use Illuminate\Foundation\Http\FormRequest;

class GuestAddToWishlistRequest extends FormRequest
{
    public function authorize()
    {
        return true; // No auth required for guests
    }

    public function rules()
    {
        return [
           'product_id' => 'required|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',

        ];
    }
}
