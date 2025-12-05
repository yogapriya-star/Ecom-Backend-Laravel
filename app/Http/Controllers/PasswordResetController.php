<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\AuthForgotPasswordResource;
use App\Http\Resources\AuthResetPasswordResource;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;


class PasswordResetController extends Controller
{
    /**
     * Forgot password
    */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $status = Password::sendResetLink($request->only('email'));

        // Pass array to Resource
        return new AuthForgotPasswordResource((object)[
            'email'  => $request->email,
            'status' => $status
        ]);
    }

    /**
     * Reset password
    */
    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            // Decrypt the encrypted data
            $payload = json_decode(Crypt::decryptString($request->data), true);

            $email = $payload['email'];
            $token = $payload['token'];

            // Reset the password
            $status = Password::reset(
                [
                    'email' => $email,
                    'password' => $request->password,
                    'password_confirmation' => $request->password_confirmation ?? $request->password,
                    'token' => $token
                ],
                function ($user) use ($request) {
                    $user->password = Hash::make($request->password);
                    $user->setRememberToken(Str::random(60));
                    $user->save();
                }
            );

            return new AuthResetPasswordResource((object)[
                'status' => $status
            ]);

        } catch (\Exception $e) {
            // Decryption failed or invalid token
            return new AuthResetPasswordResource((object)[
                'status' => Password::INVALID_TOKEN
            ]);
        }
    }

}
