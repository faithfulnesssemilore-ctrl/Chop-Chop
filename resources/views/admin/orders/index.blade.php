@extends('layouts.admin')

@section('title', 'Orders')
@section('breadcrumb', 'Orders')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Store operations</p>
        <h1>Orders</h1>
        <p class="admin-subtitle">Review customer orders, payment state, and fulfillment progress.</p>
    </div>
</section>
<section class="admin-panel">
    <div class="admin-panel-header">
        <h2>{{ number_format($orders->total()) }} orders</h2>
        <form class="admin-search" method="GET" action="{{ route('admin.orders.index') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Order, customer, email, phone" aria-label="Search orders">
            <select name="status" aria-label="Filter by order status">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                @endforeach
            </select>
            <button class="admin-button secondary" type="submit">Filter</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Placed</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Total</th>
                    <th><span class="visually-hidden">Details</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order) }}"><strong>{{ $order->uuid }}</strong></a></td>
                        <td>{{ $order->customer_name }}<div class="text-secondary small">{{ $order->customer_email }}</div></td>
                        <td>{{ $order->created_at->format('M j, Y H:i') }}</td>
                        <td><span class="admin-status {{ in_array($order->status, ['completed', 'paid'], true) ? '' : 'draft' }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></td>
                        <td>{{ str($order->payment?->status ?? 'not recorded')->replace('_', ' ')->title() }}</td>
                        <td>₦{{ number_format($order->total_cents / 100, 2) }}</td>
                        <td><a class="admin-button secondary" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-secondary">No matching orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($orders->hasPages())
        <div class="p-3">{{ $orders->links() }}</div>
    @endif
</section>
@endsection
<div>
    <!-- If you do not have a consistent goal in life, you can not live it in a consistent way. - Marcus Aurelius -->
</div>
