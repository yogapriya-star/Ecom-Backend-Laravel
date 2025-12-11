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
use App\Http\Requests\Auth\AdminResetPasswordRequest;
use App\Http\Requests\Auth\AdminForgotPasswordRequest;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminForgotPasswordMail; 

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

    /**
     * Forgot password
    */
    public function AdminforgotPassword(AdminForgotPasswordRequest $request)
    {

        $admin = Admin::where('email', $request->email)->first();

        if (!$admin) {
            return response()->json([
                'status' => false,
                'message' => 'Email not registered'
            ], 404);
        }

        // Generate token
        $token = Str::random(60);

        // Store token
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $admin->email],
            [
                'email' => $admin->email,
                'token' => $token,
                'created_at' => Carbon::now()
            ]
        );

        // Send email
        $resetUrl = config('app.frontend_url_admin') . "/reset-password.html?token=" . $token;

      Mail::to($admin->email)->send(new AdminForgotPasswordMail($resetUrl));


        return response()->json([
            'status' => true,
            'message' => 'Password reset link sent to your email.'
        ]);
    }

    /**
     * Admin Reset Password
     */
    public function AdminresetPassword(AdminResetPasswordRequest $request)
    {
        $reset = DB::table('password_reset_tokens')->where('token', $request->token)->first();

        if (!$reset) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid or expired token'
            ], 400);
        }

        $admin = Admin::where('email', $reset->email)->first();

        if (!$admin) {
            return response()->json([
                'status' => false,
                'message' => 'Admin not found'
            ], 404);
        }

        // Update admin password
        $admin->password = $request->password;
        $admin->save();

        // Delete token
        DB::table('password_reset_tokens')->where('email', $reset->email)->delete();

        return response()->json([
            'status' => true,
            'message' => 'Password successfully reset. Please log in again.'
        ]);
    }
}