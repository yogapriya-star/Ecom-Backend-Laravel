<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
             'name' => 'required|string|max:255|unique:products,name',
            'sku' => 'required|string|max:100|unique:products,sku',
            'category_id' => 'required|integer|exists:categories,id',
            'price_mrp' => 'required|numeric|min:0',
            'price_sp' => 'required|numeric|min:0',
            'discount_type' => 'required|string|in:%,Fixed',
            'tax_percentage' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'stock_alert' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:255',
            'is_featured' => 'nullable|boolean',
            'status' => 'nullable|in:active,out_of_stock,hidden',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'discount_type.in' => 'Discount type must be either % or Fixed.',
            'category_id.exists' => 'Selected category does not exist.',
            'image.image' => 'Primary image must be a valid image file.',
            'gallery.*.image' => 'Each gallery file must be a valid image.',
        ];
    }
}