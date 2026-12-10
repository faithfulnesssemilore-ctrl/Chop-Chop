<?php

namespace App\Services\Payments;

use App\Mail\ReceiptGenerated;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Notifications\OperationalAlert;
use App\Notifications\OrderStatusChanged;
use App\Services\Inventory\InventoryService;
use App\Services\ReceiptService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class PaystackPaymentService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ReceiptService $receipts,
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.paystack.secret_key'));
    }

    public function initialize(Order $order): string
    {
        $secretKey = (string) config('services.paystack.secret_key');
        if ($secretKey === '') {
            throw new RuntimeException('Paystack is not configured.');
        }

        $payment = $order->payment()->firstOrFail();
        if ($payment->status === 'paid') {
            throw new RuntimeException('This order has already been paid.');
        }

        $reservation = InventoryReservation::query()->where('order_id', $order->id)->first();
        if ($reservation?->status !== 'active') {
            throw new RuntimeException('The payment reservation for this order has expired.');
        }

        $attemptResult = DB::transaction(function () use ($payment): array {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $latestAttempt = $lockedPayment->attempts()->latest('id')->first();

            if ($latestAttempt?->status === 'pending' && $latestAttempt->authorization_url !== null) {
                return ['authorization_url' => $latestAttempt->authorization_url, 'attempt' => null];
            }

            if ($latestAttempt?->status === 'initializing') {
                throw new RuntimeException('A Paystack transaction is already being initialized. Please retry shortly.');
            }

            $attempt = $lockedPayment->attempts()->create([
                'reference' => 'CC-'.Str::upper((string) Str::uuid()),
                'status' => 'initializing',
            ]);
            $lockedPayment->update(['provider' => 'paystack', 'status' => 'pending']);

            return ['authorization_url' => null, 'attempt' => $attempt];
        }, attempts: 3);

        if (is_string($attemptResult['authorization_url'])) {
            return $attemptResult['authorization_url'];
        }

        $attempt = $attemptResult['attempt'];
        if (! $attempt instanceof PaymentAttempt) {
            throw new RuntimeException('Paystack payment attempt could not be created.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.paystack.base_url'), '/'))
                ->withToken($secretKey)
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(15)
                ->post('/transaction/initialize', [
                    'email' => $order->customer_email,
                    'amount' => $payment->amount_cents,
                    'currency' => 'NGN',
                    'reference' => $attempt->reference,
                    'callback_url' => route('payments.paystack.callback'),
                    'metadata' => [
                        'order_uuid' => $order->uuid,
                        'payment_id' => $payment->id,
                        'payment_attempt_id' => $attempt->id,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            $attempt->update(['status' => 'initialization_failed']);

            throw new RuntimeException('Paystack could not be reached. Please try again.', previous: $exception);
        }

        $data = $response->json('data');
        $authorizationUrl = is_array($data) ? ($data['authorization_url'] ?? null) : null;
        $providerReference = is_array($data) ? ($data['reference'] ?? null) : null;

        if (! $response->successful()
            || $response->json('status') !== true
            || ! is_string($authorizationUrl)
            || ! $this->isPaystackAuthorizationUrl($authorizationUrl)
            || ! is_string($providerReference)
            || ! hash_equals($attempt->reference, $providerReference)) {
            $attempt->update(['status' => 'initialization_failed']);

            throw new RuntimeException('Paystack could not initialize this payment. Please try again.');
        }

        $attempt->update([
            'authorization_url' => $authorizationUrl,
            'access_code' => is_string($data['access_code'] ?? null) ? $data['access_code'] : null,
            'status' => 'pending',
        ]);
        $payment->update(['transaction_id' => $attempt->reference]);

        return $authorizationUrl;
    }

    public function verifyAndSettle(PaymentAttempt $attempt): bool
    {
        $attempt->loadMissing('payment.order');
        $payment = $attempt->payment;

        if ($payment->status === 'paid') {
            return true;
        }

        $secretKey = (string) config('services.paystack.secret_key');
        if ($secretKey === '') {
            throw new RuntimeException('Paystack is not configured.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.paystack.base_url'), '/'))
                ->withToken($secretKey)
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(15)
                ->get('/transaction/verify/'.rawurlencode($attempt->reference));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Paystack could not verify this payment. Please try again.', previous: $exception);
        }

        $transaction = $response->json('data');
        if (! $response->successful() || $response->json('status') !== true || ! is_array($transaction)) {
            throw new RuntimeException('Paystack could not verify this payment. Please try again.');
        }

        if (! is_string($transaction['reference'] ?? null)
            || ! hash_equals($attempt->reference, $transaction['reference'])) {
            throw new RuntimeException('The payment reference could not be verified.');
        }

        $providerStatus = is_string($transaction['status'] ?? null) ? $transaction['status'] : 'pending';
        if ($providerStatus !== 'success') {
            $attempt->update(['status' => $providerStatus]);
            $payment->update(['status' => in_array($providerStatus, ['failed', 'abandoned'], true) ? 'failed' : 'pending']);

            return false;
        }

        if ((int) ($transaction['amount'] ?? -1) !== $payment->amount_cents
            || strtoupper((string) ($transaction['currency'] ?? '')) !== 'NGN') {
            throw new RuntimeException('The verified payment amount or currency does not match this order.');
        }

        try {
            $settlement = DB::transaction(function () use ($attempt, $transaction): array {
                $lockedAttempt = PaymentAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                $lockedPayment = Payment::query()->whereKey($lockedAttempt->payment_id)->lockForUpdate()->firstOrFail();
                $order = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

                if ($lockedPayment->status === 'paid') {
                    return ['settled' => false, 'order' => null, 'amount_cents' => null, 'status' => null];
                }

                $reservation = InventoryReservation::query()
                    ->where('order_id', $order->id)
                    ->lockForUpdate()
                    ->first();
                $nextOrderStatus = 'paid';
                $inventoryReviewReason = 'Payment was verified after the inventory reservation expired; manual inventory review is required.';

                if ($reservation?->status === 'active') {
                    if (! $this->inventory->confirmLegacyProductStock($order)) {
                        $nextOrderStatus = 'paid_inventory_review';
                        $inventoryReviewReason = 'Payment was verified, but legacy product stock is insufficient; manual inventory review is required.';
                    }

                    $this->inventory->confirm($reservation->id);
                } else {
                    $nextOrderStatus = 'paid_inventory_review';
                }

                $lockedAttempt->update([
                    'status' => 'success',
                    'gateway_transaction_id' => isset($transaction['id']) ? (string) $transaction['id'] : null,
                    'verified_at' => now(),
                ]);
                $lockedPayment->update([
                    'provider' => 'paystack',
                    'transaction_id' => $lockedAttempt->reference,
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                if ($order->status !== $nextOrderStatus) {
                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'from_status' => $order->status,
                        'to_status' => $nextOrderStatus,
                        'actor_id' => null,
                        'reason' => $nextOrderStatus === 'paid_inventory_review'
                            ? $inventoryReviewReason
                            : 'Paystack payment verified.',
                    ]);
                    $order->update(['status' => $nextOrderStatus]);
                }

                $lockedPayment->attempts()
                    ->whereKeyNot($lockedAttempt->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'superseded']);

                return [
                    'settled' => true,
                    'order' => $order->refresh(),
                    'amount_cents' => $lockedPayment->amount_cents,
                    'status' => $nextOrderStatus,
                ];
            }, attempts: 3);

            if ($settlement['settled']) {
                /** @var Order $order */
                $order = $settlement['order'];

                if ($order->user_id !== null) {
                    $order->user()->first()?->notify(new OrderStatusChanged($order, (string) $settlement['status']));
                }

                try {
                    $receipt = $this->receipts->ensureForPaidOrder($order);
                    Mail::to($order->customer_email)->send(new ReceiptGenerated($receipt));
                    $receipt->update(['emailed_at' => now()]);
                } catch (\Throwable $exception) {
                    report($exception);
                }

                foreach (User::role(['admin', 'super_admin'])->where('status', 'active')->get() as $admin) {
                    $admin->notify(new OperationalAlert(
                        'Order payment received',
                        'Order '.$order->uuid.' was paid successfully for ₦'.number_format(((int) $settlement['amount_cents']) / 100, 2).'.',
                        route('admin.orders.show', ['order' => $order->id]),
                    ));
                }
            }

            return true;
        } catch (QueryException $exception) {
            throw $exception;
        }
    }

    private function isPaystackAuthorizationUrl(string $url): bool
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? null) === 'https'
            && ($parts['host'] ?? null) === 'checkout.paystack.com';
    }
}
