@extends('layouts.app')

@section('title', 'My Orders | Chop Chop Naija')

@section('content')
<section class="py-5 store-account-page">
    <div class="container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4">
            <div>
                <p class="text-uppercase text-danger fw-bold small mb-1">My account</p>
                <h1 class="h2 mb-1">My orders</h1>
                <p class="text-secondary mb-0">Review your recent purchases and delivery status.</p>
            </div>
            <a href="{{ route('home') }}#menu" class="btn btn-outline-dark">Continue shopping</a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($orders as $order)
                                <tr>
                                    <td><strong>#{{ $order->id }}</strong></td>
                                    <td>{{ $order->created_at->format('M j, Y') }}</td>
                                    <td><span class="badge text-bg-light border">{{ str($order->status)->replace('_', ' ')->title() }}</span></td>
                                    <td>₦{{ number_format($order->total_cents / 100, 2) }}</td>
                                    <td class="text-end">
                                        @if ($order->payment?->status === 'paid')
                                            <a class="btn btn-sm btn-outline-dark me-1" href="{{ route('orders.receipt.download', $order) }}">Receipt</a>
                                        @endif
                                        <a class="btn btn-sm btn-outline-dark" href="{{ route('orders.show', $order) }}">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-5 text-secondary">You have not placed any orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($orders->hasPages())<div class="p-3">{{ $orders->links() }}</div>@endif
            </div>
        </div>
    </div>
</section>
@endsection
