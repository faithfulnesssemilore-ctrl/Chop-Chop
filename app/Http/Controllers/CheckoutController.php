<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\Payments\PaystackPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class CheckoutController extends Controller
{
    public function store(Request $request, CheckoutService $checkout, PaystackPaymentService $paystack): RedirectResponse
    {
        if (! $paystack->isConfigured()) {
            return to_route('cart.show')->withErrors([
                'payment' => 'Online payment is not available yet. Please try again later.',
            ]);
        }

        $validated = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'address_id' => ['nullable', 'integer'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'delivery_address' => ['required', 'string', 'max:2000'],
        ]);

        if (isset($validated['address_id'])) {
            $address = $request->user()?->addresses()->whereKey($validated['address_id'])->firstOrFail();
            abort_if($address === null, 404);

            $validated['customer_name'] = $address->recipient_name;
            $validated['customer_phone'] = $address->phone;
            $validated['delivery_address'] = implode(', ', array_filter([
                $address->address_line_1,
                $address->address_line_2,
                $address->city,
                $address->state,
                $address->postal_code,
                $address->delivery_instructions,
            ]));
        }

        $cart = Cart::query()
            ->when($request->user(), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when(! $request->user(), fn ($query) => $query->where('session_id', $request->session()->getId()))
            ->latest('id')
            ->first();

        if (! $cart) {
            $cart = Cart::query()->where('session_id', $request->session()->getId())->first();
        }

        abort_if(! $cart, 404);
        $order = $checkout->handle($cart, $validated);
        $request->session()->put('checkout_idempotency_key', (string) Str::uuid());

        try {
            return redirect()->away($paystack->initialize($order));
        } catch (\RuntimeException $exception) {
            report($exception);

            return to_route('orders.show', ['order' => $order->uuid])
                ->withErrors(['payment' => 'We could not start payment. Please try again.']);
        }
    }

    public function show(Request $request, Order $order, PaystackPaymentService $paystack): View
    {
        if ($order->user_id !== null) {
            abort_unless($request->user()?->can('view', $order), 404);
            $showCustomerName = true;
        } else {
            $showCustomerName = hash_equals($order->cart_session_id, $request->session()->getId());
        }

        $reservationIsActive = InventoryReservation::query()
            ->where('order_id', $order->id)
            ->where('status', 'active')
            ->exists();

        return view('pages.order-confirmation', [
            'order' => $order->load(['items', 'payment.attempts']),
            'cartItemCount' => 0,
            'showCustomerName' => $showCustomerName,
            'paystackConfigured' => $paystack->isConfigured(),
            'canRetryPayment' => $paystack->isConfigured()
                && $order->status === 'payment_pending'
                && $order->payment?->status !== 'paid'
                && $reservationIsActive,
        ]);
    }
}
