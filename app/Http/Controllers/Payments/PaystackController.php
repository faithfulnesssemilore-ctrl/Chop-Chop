<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\Payments\PaystackPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaystackController extends Controller
{
    public function retry(Request $request, Order $order, PaystackPaymentService $paystack): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        if (! $paystack->isConfigured()) {
            return to_route('orders.show', ['order' => $order->uuid])
                ->withErrors(['payment' => 'Online payment is not available yet. Please try again later.']);
        }

        if ($order->payment()->where('status', 'paid')->exists()) {
            return to_route('orders.show', ['order' => $order->uuid]);
        }

        try {
            return redirect()->away($paystack->initialize($order));
        } catch (RuntimeException $exception) {
            Log::warning('Paystack transaction initialization failed.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);

            return to_route('orders.show', ['order' => $order->uuid])
                ->withErrors(['payment' => 'We could not start payment. Please try again.']);
        }
    }

    public function callback(Request $request, PaystackPaymentService $paystack): RedirectResponse
    {
        $reference = $request->query('reference');
        abort_unless(is_string($reference) && $reference !== '', 404);

        $attempt = PaymentAttempt::query()
            ->with(['payment.order'])
            ->where('reference', $reference)
            ->firstOrFail();
        $order = $attempt->payment->order;
        $this->authorizeOrderAccess($request, $order);

        try {
            if ($paystack->verifyAndSettle($attempt)) {
                return to_route('orders.show', ['order' => $order->uuid])
                    ->with('status', 'Your payment has been verified.');
            }
        } catch (RuntimeException $exception) {
            Log::warning('Paystack callback verification failed.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);
        }

        return to_route('orders.show', ['order' => $order->uuid])
            ->withErrors(['payment' => 'Payment has not been confirmed. You can try again while this order is pending.']);
    }

    public function webhook(Request $request, PaystackPaymentService $paystack): Response
    {
        if (! $this->hasValidWebhookSignature($request)) {
            return response('Invalid signature.', 401);
        }

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload)) {
            return response('Invalid payload.', 400);
        }

        if (($payload['event'] ?? null) !== 'charge.success') {
            return response('OK');
        }

        $reference = $payload['data']['reference'] ?? null;
        if (! is_string($reference) || $reference === '') {
            return response('Invalid reference.', 400);
        }

        $attempt = PaymentAttempt::query()->where('reference', $reference)->first();
        if ($attempt === null) {
            return response('OK');
        }

        try {
            $paystack->verifyAndSettle($attempt);
        } catch (RuntimeException $exception) {
            Log::warning('Paystack webhook verification failed.', [
                'payment_attempt_id' => $attempt->id,
                'exception' => $exception::class,
            ]);

            return response('Payment verification unavailable.', 503);
        }

        return response('OK');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        if ($order->user_id !== null) {
            abort_unless($request->user()?->can('view', $order), 404);

            return;
        }

        abort_unless(hash_equals($order->cart_session_id, $request->session()->getId()), 404);
    }

    private function hasValidWebhookSignature(Request $request): bool
    {
        $rawBody = $request->getContent();
        $paystackSignature = $request->header('Paystack-Signature');
        if (is_string($paystackSignature)) {
            $secret = (string) config('services.paystack.webhook_secret');
            if ($secret === '') {
                return false;
            }

            $timestamp = null;
            $signatures = [];
            foreach (explode(',', $paystackSignature) as $component) {
                [$name, $value] = array_pad(explode('=', trim($component), 2), 2, '');
                if ($name === 't' && ctype_digit($value)) {
                    $timestamp = (int) $value;
                } elseif ($name === 'v1') {
                    $separator = strpos($value, ':');
                    if ($separator !== false) {
                        $signatures[] = substr($value, $separator + 1);
                    }
                }
            }

            if ($timestamp === null || abs(now()->timestamp - $timestamp) > 300) {
                return false;
            }

            $expected = hash_hmac('sha512', $timestamp.'.'.$rawBody, $secret);
            foreach ($signatures as $signature) {
                if (preg_match('/^[a-f0-9]{128}$/', $signature) === 1 && hash_equals($expected, $signature)) {
                    return true;
                }
            }

            return false;
        }

        $legacySignature = $request->header('x-paystack-signature');
        $secretKey = (string) config('services.paystack.secret_key');

        return is_string($legacySignature)
            && $legacySignature !== ''
            && $secretKey !== ''
            && hash_equals(hash_hmac('sha512', $rawBody, $secretKey), $legacySignature);
    }
}
