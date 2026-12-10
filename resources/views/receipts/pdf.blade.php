<!DOCTYPE html>
<html lang="en-NG">
<head>
    <meta charset="utf-8">
    <title>{{ $snapshot['receipt_number'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2933; font-size: 12px; margin: 28px; }
        .header { border-bottom: 3px solid #174c3c; padding-bottom: 18px; margin-bottom: 24px; }
        .brand { color: #174c3c; font-size: 24px; font-weight: 700; }
        .meta { color: #66716b; margin-top: 6px; }
        .section { margin: 18px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f5f2; text-align: left; padding: 9px; border-bottom: 1px solid #dfe6e1; }
        td { padding: 9px; border-bottom: 1px solid #edf1ee; vertical-align: top; }
        .right { text-align: right; }
        .totals { width: 55%; margin-left: auto; }
        .totals td { border: 0; }
        .grand-total { font-size: 16px; color: #174c3c; font-weight: 700; }
        .footer { border-top: 1px solid #dfe6e1; margin-top: 28px; padding-top: 12px; color: #66716b; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Chop Chop Naija</div>
        <div class="meta">Payment receipt · {{ $snapshot['receipt_number'] }}</div>
    </div>

    <table>
        <tr>
            <td>
                <strong>Receipt for</strong><br>
                {{ $snapshot['customer_name'] }}<br>
                {{ $snapshot['customer_email'] }}<br>
                {{ $snapshot['customer_phone'] }}
            </td>
            <td class="right">
                <strong>Order</strong><br>
                {{ $snapshot['order_uuid'] }}<br>
                Issued {{ \Illuminate\Support\Carbon::parse($snapshot['issued_at'])->format('D, M j, Y g:i A') }}<br>
                Paid {{ $snapshot['paid_at'] ? \Illuminate\Support\Carbon::parse($snapshot['paid_at'])->format('D, M j, Y g:i A') : 'Pending' }}
            </td>
        </tr>
    </table>

    <div class="section">
        <strong>Delivery address</strong><br>
        {{ $snapshot['delivery_address'] }}
    </div>

    <table>
        <thead>
            <tr><th>Item</th><th>Qty</th><th class="right">Unit price</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            @foreach ($snapshot['items'] as $item)
                <tr>
                    <td>
                        {{ $item['product_name'] }}
                        @if (! empty($item['special_instructions']))
                            <br><small>Instructions: {{ $item['special_instructions'] }}</small>
                        @endif
                    </td>
                    <td>{{ $item['quantity'] }}</td>
                    <td class="right">₦{{ number_format($item['unit_price_cents'] / 100, 2) }}</td>
                    <td class="right">₦{{ number_format($item['line_total_cents'] / 100, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">₦{{ number_format($snapshot['subtotal_cents'] / 100, 2) }}</td></tr>
        @if ($snapshot['discount_cents'] > 0)
            <tr><td>Discount {{ $snapshot['promotion_code'] ? '('.$snapshot['promotion_code'].')' : '' }}</td><td class="right">-₦{{ number_format($snapshot['discount_cents'] / 100, 2) }}</td></tr>
        @endif
        <tr class="grand-total"><td>Amount paid</td><td class="right">₦{{ number_format($snapshot['total_cents'] / 100, 2) }}</td></tr>
    </table>

    <div class="section">
        <strong>Payment</strong><br>
        Provider: {{ $snapshot['payment_provider'] ?: 'Paystack' }}<br>
        Transaction: {{ $snapshot['transaction_id'] ?: 'Pending' }}
    </div>

    <div class="footer">This receipt confirms payment for the order identified above. Thank you for choosing Chop Chop Naija.</div>
</body>
</html>
