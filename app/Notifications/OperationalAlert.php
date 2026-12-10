<?php

namespace App\Notifications;

use App\Notifications\Concerns\UsesBrandedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OperationalAlert extends Notification
{
    use Queueable, UsesBrandedEmail;

    public function __construct(private readonly string $title, private readonly string $message, private readonly ?string $url = null) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return $this->brandedMailMessage(
            subject: $this->title,
            eyebrow: 'OPERATIONS ALERT',
            title: $this->title,
            greeting: 'Hello, '.$notifiable->name.'.',
            message: $this->message,
            actionText: $this->url === null ? null : 'Open in admin',
            actionUrl: $this->url,
            footerNote: 'This message was sent to authorized Chop Chop Naija staff.',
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
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
