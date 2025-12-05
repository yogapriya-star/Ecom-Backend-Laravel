<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Allow public access
    }

    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => [
                'required',
                'regex:/^[6-9]\d{9}$/',
                'unique:users,phone'
            ],
            'password' => 'required|min:8|confirmed', // confirms password_confirmation
        ];
    }

    public function messages(): array
    {
        return [
            'password.confirmed' => 'Password and Confirm Password must match',
            'phone.regex' => 'Phone number must be a valid 10-digit Indian mobile number.',
            'password.confirmed' => 'Password and Confirm Password must match'
        ];
    }
}
