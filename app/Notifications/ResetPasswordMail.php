<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordBase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Crypt;

class ResetPasswordMail extends ResetPasswordBase
{
    public function toMail($notifiable)
    {
        // Create payload with email + token
        $payload = json_encode([
            'email' => $notifiable->email,
            'token' => $this->token
        ]);

        // Encrypt the payload
        $encryptedData = Crypt::encryptString($payload);

        // Frontend URL
        $frontendUrl = config('app.frontend_url') . '/reset-password.html?data=' . urlencode($encryptedData);

        return (new MailMessage)
            ->subject('Reset Password Notification')
            ->line('You are receiving this email because we requested a password reset for your account.')
            ->action('Reset Password', $frontendUrl)
            ->line('If you did not request a password reset, no further action is required.');
    }
}
