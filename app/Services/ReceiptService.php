<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Receipt;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ReceiptService
{
    public function ensureForPaidOrder(Order $order): Receipt
    {
        $order->loadMissing(['items', 'payment', 'user']);

        if ($order->payment?->status !== 'paid') {
            throw new \RuntimeException('A receipt can only be generated for a paid order.');
        }

        $existing = $order->receipt()->first();
        if ($existing !== null) {
            if ($existing->pdf_path === null) {
                $this->generatePdf($existing, $order);
            }

            return $existing->refresh();
        }

        $receiptNumber = 'CC-'.$order->created_at->format('Ymd').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
        $snapshot = [
            'receipt_number' => $receiptNumber,
            'order_uuid' => $order->uuid,
            'issued_at' => now()->toIso8601String(),
            'customer_name' => $order->customer_name,
            'customer_email' => $order->customer_email,
            'customer_phone' => $order->customer_phone,
            'delivery_address' => $order->delivery_address,
            'subtotal_cents' => (int) ($order->subtotal_cents ?? $order->total_cents),
            'discount_cents' => (int) $order->discount_cents,
            'total_cents' => (int) $order->total_cents,
            'promotion_code' => $order->promotion_code,
            'payment_provider' => $order->payment->provider,
            'transaction_id' => $order->payment->transaction_id,
            'paid_at' => $order->payment->paid_at?->toIso8601String(),
            'items' => $order->items->map(fn ($item): array => [
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price_cents' => $item->unit_price_cents,
                'line_total_cents' => $item->line_total_cents,
                'special_instructions' => $item->special_instructions,
            ])->all(),
        ];

        $receipt = Receipt::query()->create([
            'order_id' => $order->id,
            'payment_id' => $order->payment->id,
            'receipt_number' => $receiptNumber,
            'snapshot' => $snapshot,
        ]);

        $this->generatePdf($receipt, $order);

        return $receipt->refresh();
    }

    public function generatePdf(Receipt $receipt, Order $order): void
    {
        $order->loadMissing(['items', 'payment']);
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('receipts.pdf', [
            'receipt' => $receipt,
            'order' => $order,
            'snapshot' => $receipt->snapshot,
        ])->render());
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $path = 'receipts/'.$receipt->receipt_number.'-'.Str::lower(Str::random(6)).'.pdf';
        Storage::disk('local')->put($path, $dompdf->output());
        $receipt->update(['pdf_path' => $path]);
    }
}
