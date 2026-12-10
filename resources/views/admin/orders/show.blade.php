@extends('layouts.admin')

@section('title', 'Order '.$order->uuid)
@section('breadcrumb', 'Order details')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Order details</p>
        <h1>{{ $order->uuid }}</h1>
        <p class="admin-subtitle">Placed {{ $order->created_at->format('M j, Y H:i') }}</p>
    </div>
</section>

@if ($errors->any())
    <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <section class="admin-panel mb-3">
            <div class="admin-panel-header">
                <h2>Items</h2>
                <span class="admin-status {{ in_array($order->status, ['completed', 'paid'], true) ? '' : 'draft' }}">{{ str($order->status)->replace('_', ' ')->title() }}</span>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Item</th><th>Instructions</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr></thead>
                    <tbody>
                        @forelse ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td>{{ $item->special_instructions ?: '—' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>₦{{ number_format($item->unit_price_cents / 100, 2) }}</td>
                                <td>₦{{ number_format($item->line_total_cents / 100, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-secondary">No order items recorded.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr><th colspan="4" class="text-end">Order total</th><th>₦{{ number_format($order->total_cents / 100, 2) }}</th></tr></tfoot>
                </table>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-header"><h2>Status history</h2></div>
            <div class="admin-panel-body">
                @forelse ($order->statusHistories as $history)
                    <div class="border-bottom py-2">
                        <strong>{{ str($history->to_status)->replace('_', ' ')->title() }}</strong>
                        <span class="text-secondary">by {{ $history->actor?->name ?? 'System' }} · {{ $history->created_at->format('M j, Y H:i') }}</span>
                        @if ($history->reason)<p class="mb-0 mt-1 text-secondary">{{ $history->reason }}</p>@endif
                    </div>
                @empty
                    <p class="mb-0 text-secondary">No status changes recorded.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="admin-panel mb-3">
            <div class="admin-panel-header"><h2>Customer &amp; delivery</h2></div>
            <div class="admin-panel-body">
                <p><strong>{{ $order->customer_name }}</strong><br>{{ $order->customer_email }}<br>{{ $order->customer_phone }}</p>
                <p class="mb-0"><strong>Delivery address</strong><br>{{ $order->delivery_address }}</p>
            </div>
        </section>

        <section class="admin-panel mb-3">
            <div class="admin-panel-header"><h2>Payment</h2></div>
            <div class="admin-panel-body">
                <p class="mb-1"><strong>Status:</strong> {{ str($order->payment?->status ?? 'not recorded')->replace('_', ' ')->title() }}</p>
                <p class="mb-1"><strong>Amount:</strong> ₦{{ number_format(($order->payment?->amount_cents ?? $order->total_cents) / 100, 2) }}</p>
                @if ($order->payment?->provider)<p class="mb-1"><strong>Provider:</strong> {{ $order->payment->provider }}</p>@endif
                @if ($order->payment?->transaction_id)<p class="mb-0"><strong>Reference:</strong> {{ $order->payment->transaction_id }}</p>@endif
            </div>
        </section>

        @if ($order->payment?->status === 'paid')
            <section class="admin-panel mb-3">
                <div class="admin-panel-header"><h2>Receipt</h2></div>
                <div class="admin-panel-body d-grid gap-2">
                    <a class="admin-button secondary" href="{{ route('admin.orders.receipt.download', $order) }}"><i class="fa-solid fa-file-pdf"></i> Download PDF</a>
                    <form method="POST" action="{{ route('admin.orders.receipt.resend', $order) }}">
                        @csrf
                        <button class="admin-button" type="submit"><i class="fa-solid fa-envelope"></i> Email receipt</button>
                    </form>
                </div>
            </section>
        @endif

        <section class="admin-panel">
            <div class="admin-panel-header"><h2>Update fulfillment</h2></div>
            <div class="admin-panel-body">
                @if ($nextStatuses !== [])
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="vstack gap-3">
                        @csrf
                        @method('PATCH')
                        <div class="admin-field">
                            <label for="order-status">Next status</label>
                            <select id="order-status" name="status" required>
                                @foreach ($nextStatuses as $status)
                                    <option value="{{ $status }}">{{ str($status)->replace('_', ' ')->title() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin-field">
                            <label for="order-reason">Staff note</label>
                            <textarea id="order-reason" name="reason" maxlength="500" rows="3">{{ old('reason') }}</textarea>
                        </div>
                        <button class="admin-button" type="submit">Save status</button>
                    </form>
                @else
                    <p class="mb-0 text-secondary">No fulfillment transition is available from this status.</p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
