<?php

namespace Tests\Feature;

use App\Mail\ReceiptGenerated;
use App\Models\Order;
use App\Models\Product;
use App\Services\ReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_order_generates_one_private_pdf_receipt(): void
    {
        Storage::fake('local');

        $order = Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => (string) Str::uuid(),
            'customer_name' => 'Ada Customer',
            'customer_email' => 'ada@example.test',
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street',
            'status' => 'paid',
            'subtotal_cents' => 1299,
            'discount_cents' => 500,
            'total_cents' => 799,
            'promotion_code' => 'SAVE500',
        ]);
        $product = Product::factory()->create();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price_cents' => 1299,
            'line_total_cents' => 1299,
        ]);
        $payment = $order->payment()->create([
            'idempotency_key' => (string) Str::uuid(),
            'provider' => 'paystack',
            'transaction_id' => 'CC-TEST-001',
            'amount_cents' => 799,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $receipt = app(ReceiptService::class)->ensureForPaidOrder($order);
        $again = app(ReceiptService::class)->ensureForPaidOrder($order);

        $this->assertSame($receipt->id, $again->id);
        $this->assertSame($payment->id, $receipt->payment_id);
        $this->assertSame(1299, $receipt->snapshot['subtotal_cents']);
        $this->assertSame(500, $receipt->snapshot['discount_cents']);
        $this->assertSame(799, $receipt->snapshot['total_cents']);
        $this->assertSame('SAVE500', $receipt->snapshot['promotion_code']);
        $this->assertNotNull($receipt->pdf_path);
        Storage::disk('local')->assertExists($receipt->pdf_path);
        $this->assertDatabaseCount('receipts', 1);

        $content = (new ReceiptGenerated($receipt))->content();
        $this->assertSame('emails.branded-message', $content->html);
        $this->assertSame('emails.branded-message-text', $content->text);
        $html = view($content->html, $content->with)->render();
        $text = view($content->text, $content->with)->render();
        $this->assertStringContainsString($receipt->receipt_number, $html);
        $this->assertStringContainsString($receipt->order->uuid, $text);
    }

    public function test_guest_cannot_download_another_orders_receipt(): void
    {
        $order = Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => (string) Str::uuid(),
            'customer_name' => 'Private Customer',
            'customer_email' => 'private@example.test',
            'customer_phone' => '+2348000000000',
            'delivery_address' => 'Private Address',
            'status' => 'paid',
            'total_cents' => 799,
        ]);
        $order->payment()->create([
            'idempotency_key' => (string) Str::uuid(),
            'provider' => 'paystack',
            'transaction_id' => 'CC-PRIVATE',
            'amount_cents' => 799,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->get(route('orders.receipt.download', $order))
            ->assertNotFound();
    }
}
