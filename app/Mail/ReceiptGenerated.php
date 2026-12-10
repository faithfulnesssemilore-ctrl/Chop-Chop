<?php

namespace App\Mail;

use App\Models\Receipt;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ReceiptGenerated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public readonly Receipt $receipt)
    {
        $this->receipt->loadMissing('order.payment');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment receipt '.$this->receipt->receipt_number,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'emails.branded-message',
            text: 'emails.branded-message-text',
            with: [
                'eyebrow' => 'PAYMENT CONFIRMED',
                'title' => 'Your receipt is ready',
                'greeting' => 'Hello, '.$this->receipt->order->customer_name.'.',
                'bodyCopy' => 'Your Paystack payment has been confirmed. A PDF copy of your receipt is attached to this email.',
                'details' => [
                    'Receipt number' => $this->receipt->receipt_number,
                    'Order reference' => $this->receipt->order->uuid,
                    'Total paid' => '₦'.number_format(($this->receipt->snapshot['total_cents'] ?? 0) / 100, 2),
                ],
                'code' => null,
                'actionText' => 'View order',
                'actionUrl' => route('orders.show', ['order' => $this->receipt->order->uuid]),
                'footerNote' => 'Thank you for choosing Chop Chop Naija.',
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! is_string($this->receipt->pdf_path) || ! Storage::disk('local')->exists($this->receipt->pdf_path)) {
            return [];
        }

        return [
            Attachment::fromStorageDisk('local', $this->receipt->pdf_path)
                ->as($this->receipt->receipt_number.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
