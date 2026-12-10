<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\CampaignAnnouncement;
use App\Notifications\EmailVerificationOtp;
use App\Notifications\OperationalAlert;
use App\Notifications\OrderStatusChanged;
use App\Notifications\PasswordResetNotification;
use App\Notifications\ReservationStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_notification_emails_use_branded_html_and_text_views(): void
    {
        $user = User::factory()->create(['name' => 'Ada Okafor']);
        $order = Order::query()->create([
            'uuid' => 'order-reference-123',
            'idempotency_key' => 'idempotency-key-123',
            'cart_session_id' => 'cart-session-123',
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street',
            'status' => 'paid',
            'total_cents' => 125000,
        ]);
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => '+2348000000000',
            'email' => $user->email,
            'guests' => 2,
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'status' => 'confirmed',
            'items' => [],
        ]);

        $messages = [
            (new EmailVerificationOtp('048219'))->toMail($user),
            (new PasswordResetNotification('reset-token-123'))->toMail($user),
            (new OrderStatusChanged($order, 'paid'))->toMail($user),
            (new ReservationStatusChanged($reservation))->toMail($user),
            (new CampaignAnnouncement('Weekend offer', 'Save on selected meals.', route('products.index')))->toMail($user),
            (new OperationalAlert('New reservation', 'A new table request needs review.', route('admin.reservations.index')))->toMail($user),
        ];

        foreach ($messages as $message) {
            $this->assertBrandedMail($message);
        }

        $otpMessage = $messages[0];
        $this->assertSame('048219', $otpMessage->viewData['code']);
        $this->assertStringContainsString('048219', view($otpMessage->view[0], $otpMessage->viewData)->render());

        $resetMessage = $messages[1];
        $this->assertStringContainsString('reset-token-123', $resetMessage->viewData['actionUrl']);
    }

    public function test_user_password_reset_uses_the_branded_notification(): void
    {
        $user = User::factory()->create();
        Notification::fake();

        $user->sendPasswordResetNotification('reset-token-456');

        Notification::assertSentTo($user, PasswordResetNotification::class);
    }

    private function assertBrandedMail(MailMessage $message): void
    {
        $this->assertSame([
            'emails.branded-message',
            'emails.branded-message-text',
        ], $message->view);

        $html = view($message->view[0], $message->viewData)->render();
        $text = view($message->view[1], $message->viewData)->render();

        $this->assertStringContainsString('CHOP CHOP', $html);
        $this->assertStringContainsString('CHOP CHOP NAIJA', $text);
        $this->assertStringNotContainsString('<script', $html);
    }
}
