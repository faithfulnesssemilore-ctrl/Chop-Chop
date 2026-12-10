<?php

namespace App\Notifications;

use App\Notifications\Concerns\UsesBrandedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationOtp extends Notification
{
    use Queueable, UsesBrandedEmail;

    public function __construct(private readonly string $code) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return $this->brandedMailMessage(
            subject: 'Verify your email address',
            eyebrow: 'ACCOUNT SECURITY',
            title: 'Verify your email',
            greeting: 'Welcome to Chop Chop Naija.',
            message: 'Enter the one-time code below to verify your email address. It expires in 10 minutes.',
            code: $this->code,
            footerNote: 'If you did not create an account, you can ignore this message.',
        );
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
