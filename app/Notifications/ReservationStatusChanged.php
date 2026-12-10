<?php

namespace App\Notifications;

use App\Models\Reservation;
use App\Notifications\Concerns\UsesBrandedEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationStatusChanged extends Notification
{
    use Queueable, UsesBrandedEmail;

    public function __construct(private readonly Reservation $reservation) {}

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
        $status = str($this->reservation->status)->headline()->toString();
        $details = [
            'Date' => $this->reservation->date->format('D, M j, Y'),
            'Time' => $this->reservation->time,
            'Guests' => (string) $this->reservation->guests,
            'Status' => $status,
        ];

        if ($this->reservation->rejection_reason) {
            $details['Reason'] = $this->reservation->rejection_reason;
        }

        return $this->brandedMailMessage(
            subject: 'Reservation '.$status.' - Chop Chop Naija',
            eyebrow: 'RESERVATION UPDATE',
            title: 'Your reservation has been updated',
            greeting: 'Hello, '.$notifiable->name.'.',
            message: 'Here are the latest details for your table request.',
            details: $details,
            actionText: 'Visit Chop Chop Naija',
            actionUrl: route('home').'#reservation',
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
            'title' => 'Reservation '.str($this->reservation->status)->headline(),
            'message' => 'Your reservation on '.$this->reservation->date->format('M j, Y').' at '.$this->reservation->time.' is '.$this->reservation->status.'.',
            'reservation_id' => $this->reservation->id,
            'status' => $this->reservation->status,
            'url' => route('home').'#reservation',
        ];
    }
}
