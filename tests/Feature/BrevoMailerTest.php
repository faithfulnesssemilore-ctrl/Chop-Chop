<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;
use Tests\TestCase;

class BrevoMailerTest extends TestCase
{
    public function test_brevo_mailer_uses_the_api_transport(): void
    {
        config(['services.brevo.key' => 'test-brevo-api-key']);

        $transport = Mail::mailer('brevo')->getSymfonyTransport();

        $this->assertInstanceOf(BrevoApiTransport::class, $transport);
        $this->assertSame('brevo', config('mail.mailers.brevo.transport'));
    }

    public function test_brevo_mailer_requires_an_api_key(): void
    {
        config(['services.brevo.key' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('BREVO_API_KEY is not configured.');

        Mail::mailer('brevo')->getSymfonyTransport();
    }
}
