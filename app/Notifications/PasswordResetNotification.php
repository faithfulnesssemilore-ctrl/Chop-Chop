<?php

namespace App\Notifications;

use App\Notifications\Concerns\UsesBrandedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetNotification extends Notification
{
    use Queueable, UsesBrandedEmail;

    public function __construct(#[\SensitiveParameter] private readonly string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expiresInMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return $this->brandedMailMessage(
            subject: 'Reset your Chop Chop Naija password',
            eyebrow: 'ACCOUNT SECURITY',
            title: 'Reset your password',
            greeting: 'Hello, '.$notifiable->name.'.',
            message: 'We received a request to reset the password for your account. Use the secure button below to choose a new password.',
            details: ['Link expires in' => $expiresInMinutes.' minutes'],
            actionText: 'Reset password',
            actionUrl: $resetUrl,
            footerNote: 'If you did not request a password reset, you can safely ignore this message.',
        );
    }
}
