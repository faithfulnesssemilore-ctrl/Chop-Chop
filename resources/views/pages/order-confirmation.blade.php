@extends('layouts.app')

@section('title', 'Order '.$order->uuid.' | Chop Chop Naija')

@section('content')
<section class="py-5 store-order-page">
    <div class="container" style="max-width: 760px">
        <span class="slbl">Order received</span>
        @if ($showCustomerName)
            <h1 class="stitle">Thanks, <span>{{ $order->customer_name }}</span></h1>
        @else
            <h1 class="stitle">Order <span>status</span></h1>
        @endif
        <p class="sdesc">Order reference: <strong>{{ $order->uuid }}</strong></p>

        <div class="border-top border-bottom py-4 my-4">
            <div class="d-flex justify-content-between gap-3">
                <h2 class="h5">Payment status</h2>
                <span class="badge text-bg-warning">{{ str($order->payment->status)->replace('_', ' ')->title() }}</span>
            </div>
            @if ($order->status === 'paid_inventory_review')
                <p class="small text-danger mb-0">Payment was received after the stock reservation expired. Our team must review availability before fulfillment.</p>
            @elseif ($order->payment->status === 'paid')
                <p class="small text-secondary mb-0">Your Paystack payment has been verified.</p>
            @elseif ($order->payment->status === 'failed')
                <p class="small text-secondary mb-0">Payment was not completed. You can try again while this order is still pending.</p>
            @elseif ($order->payment->status === 'expired')
                <p class="small text-secondary mb-0">The payment window expired and reserved stock was released. Please place a new order.</p>
            @else
                <p class="small text-secondary mb-0">Complete payment to confirm your order. We will verify it with Paystack before fulfillment.</p>
            @endif
            @if ($errors->any())
                <p class="small text-danger mt-2 mb-0" role="alert">{{ $errors->first('payment') }}</p>
            @endif
            @if ($canRetryPayment)
                <form method="POST" action="{{ route('orders.pay', $order) }}" class="mt-3">
                    @csrf
                    <button class="btn-red" type="submit">{{ $order->payment->status === 'failed' ? 'Try payment again' : 'Continue to payment' }}</button>
                </form>
            @endif
        </div>

        <h2 class="h5">Order summary</h2>
        @foreach ($order->items as $item)
            <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                <strong>₦{{ number_format($item->line_total_cents / 100, 2) }}</strong>
            </div>
        @endforeach
        <div class="d-flex justify-content-between gap-3 py-3">
            <strong>Total</strong>
            <strong>₦{{ number_format($order->total_cents / 100, 2) }}</strong>
        </div>

        @if ($order->payment->status === 'paid')
            <a class="btn-red mt-3" href="{{ route('orders.receipt.download', $order) }}"><i class="fas fa-file-pdf" aria-hidden="true"></i>Download receipt</a>
        @endif
        <a class="btn-red mt-3 ms-2" href="{{ route('home') }}"><i class="fas fa-utensils" aria-hidden="true"></i>Return to menu</a>
    </div>
</section>
@endsection