@extends('layouts.app')

@section('title', 'Order '.$order->uuid.' | Chop Chop Naija')

@section('content')
<section class="py-5">
    <div class="container" style="max-width: 760px">
        <span class="slbl">Order received</span>
        <h1 class="stitle">Thanks, <span>{{ $order->customer_name }}</span></h1>
        <p class="sdesc">Order reference: <strong>{{ $order->uuid }}</strong></p>

        <div class="border-top border-bottom py-4 my-4">
            <div class="d-flex justify-content-between gap-3">
                <h2 class="h5">Payment status</h2>
                <span class="badge text-bg-warning">{{ str($order->payment->status)->replace('_', ' ')->title() }}</span>
            </div>
            <p class="small text-secondary mb-0">Payment processing is not configured. This order has not been charged and will remain pending until a payment provider is connected.</p>
        </div>

        <h2 class="h5">Order summary</h2>
        @foreach ($order->items as $item)
            <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                <strong>${{ number_format($item->line_total_cents / 100, 2) }}</strong>
            </div>
        @endforeach
        <div class="d-flex justify-content-between gap-3 py-3">
            <strong>Total</strong>
            <strong>${{ number_format($order->total_cents / 100, 2) }}</strong>
        </div>

        <a class="btn-red mt-3" href="{{ route('home') }}"><i class="fas fa-utensils" aria-hidden="true"></i>Return to menu</a>
    </div>
</section>
@endsection