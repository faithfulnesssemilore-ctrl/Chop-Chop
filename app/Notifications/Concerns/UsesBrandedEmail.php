<?php

namespace App\Notifications\Concerns;

use Illuminate\Notifications\Messages\MailMessage;

trait UsesBrandedEmail
{
    /**
     * @param  array<string, string>  $details
     */
    protected function brandedMailMessage(
        string $subject,
        string $eyebrow,
        string $title,
        string $greeting,
        string $message,
        array $details = [],
        ?string $code = null,
        ?string $actionText = null,
        ?string $actionUrl = null,
        ?string $footerNote = null,
    ): MailMessage {
        return (new MailMessage)
            ->subject($subject)
            ->view(['emails.branded-message', 'emails.branded-message-text'], [
                'eyebrow' => $eyebrow,
                'title' => $title,
                'greeting' => $greeting,
                'bodyCopy' => $message,
                'details' => $details,
                'code' => $code,
                'actionText' => $actionText,
                'actionUrl' => $actionUrl,
                'footerNote' => $footerNote,
            ]);
    }
}
