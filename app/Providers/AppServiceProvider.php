<?php

namespace App\Providers;

use App\Listeners\AttachGuestCartAfterLogin;
use App\Listeners\RecordFailedPrivilegedLogin;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, AttachGuestCartAfterLogin::class);
        Event::listen(Failed::class, RecordFailedPrivilegedLogin::class);

        Mail::extend('brevo', function (): TransportInterface {
            $apiKey = config('services.brevo.key');

            if (! is_string($apiKey) || $apiKey === '') {
                throw new \RuntimeException('BREVO_API_KEY is not configured.');
            }

            return (new BrevoTransportFactory)->create(
                new Dsn('brevo+api', 'default', $apiKey)
            );
        });
    }
}
