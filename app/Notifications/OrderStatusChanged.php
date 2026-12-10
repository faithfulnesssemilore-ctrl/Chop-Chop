<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\UsesBrandedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChanged extends Notification
{
    use Queueable, UsesBrandedEmail;

    public function __construct(private readonly Order $order, private readonly string $status) {}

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
        $status = str($this->status)->headline()->toString();

        return $this->brandedMailMessage(
            subject: 'Order '.$this->order->uuid.' update',
            eyebrow: 'ORDER UPDATE',
            title: 'Your order has been updated',
            greeting: 'Hello, '.$notifiable->name.'.',
            message: 'The latest status for your order is '.$status.'.',
            details: [
                'Order reference' => $this->order->uuid,
                'Status' => $status,
                'Total' => '₦'.number_format(($this->order->total_cents ?? 0) / 100, 2),
            ],
            actionText: 'View order',
            actionUrl: route('orders.show', ['order' => $this->order->uuid]),
            footerNote: 'Thank you for choosing Chop Chop Naija.',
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
            'title' => 'Order status updated',
            'message' => 'Order '.$this->order->uuid.' is now '.str($this->status)->headline().'.',
            'order_uuid' => $this->order->uuid,
            'status' => $this->status,
            'url' => route('orders.show', ['order' => $this->order->uuid]),
        ];
    }
}
