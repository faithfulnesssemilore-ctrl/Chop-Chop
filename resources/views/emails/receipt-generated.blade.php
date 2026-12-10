<div style="font-family:Arial,sans-serif;color:#1f2933">
    <h2>Thank you for your payment</h2>
    <p>Your Chop Chop Naija payment receipt is attached as a PDF.</p>
    <p><strong>Receipt:</strong> {{ $receipt->receipt_number }}</p>
    <p><strong>Order:</strong> {{ $receipt->order->uuid }}</p>
    <p>You can also download it from the order status page after sign-in or while keeping the original guest session.</p>
</div>
