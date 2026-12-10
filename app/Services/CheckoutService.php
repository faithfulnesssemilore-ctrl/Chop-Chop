<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CheckoutService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly PromotionService $promotionService,
    ) {}

    /** @param array{ idempotency_key: string, customer_name: string, customer_email: string, customer_phone: string, delivery_address: string } $data */
    public function handle(Cart $cart, array $data): Order
    {
        try {
            return DB::transaction(function () use ($cart, $data): Order {
                $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
                $existingOrder = Order::query()->where('idempotency_key', $data['idempotency_key'])->first();

                if ($existingOrder !== null) {
                    abort_unless($existingOrder->cart_session_id === $lockedCart->session_id, 409);

                    return $existingOrder;
                }

                $items = $lockedCart->items()->with(['product', 'variant'])->get();

                if ($items->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
                }

                $totalCents = 0;
                $orderItems = [];
                $reservationItems = [];

                foreach ($items as $item) {
                    $product = $item->product;
                    if (! $product->is_active || $product->status !== 'active') {
                        throw ValidationException::withMessages([
                            'cart' => "{$product->name} is no longer available. Please review your cart.",
                        ]);
                    }

                    if ($item->variant_id === null) {
                        if ($product->variants()->where('is_active', true)->exists()) {
                            throw ValidationException::withMessages([
                                'cart' => "{$product->name} needs a valid product configuration. Please update your cart.",
                            ]);
                        }

                        $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                        $pendingQuantity = OrderItem::query()
                            ->where('product_id', $product->id)
                            ->whereNull('variant_id')
                            ->where('stock_deducted', false)
                            ->whereHas('order', fn ($query) => $query->where('status', 'payment_pending'))
                            ->sum('quantity');

                        if ($lockedProduct->stock_quantity - $pendingQuantity < $item->quantity) {
                            throw ValidationException::withMessages([
                                'cart' => "{$product->name} no longer has enough stock. Please review your cart.",
                            ]);
                        }
                    } else {
                        $variant = $item->variant;
                        if ($variant === null || ! $variant->is_active) {
                            throw ValidationException::withMessages([
                                'cart' => "{$product->name} has a configuration that is no longer available.",
                            ]);
                        }

                        $available = $this->inventoryService->getAvailableQuantity($item->variant_id);
                        if ($available < $item->quantity) {
                            throw ValidationException::withMessages([
                                'cart' => "{$product->name} no longer has enough stock. Please review your cart.",
                            ]);
                        }

                        $reservationItems[] = [
                            'variant_id' => $item->variant_id,
                            'quantity' => $item->quantity,
                        ];
                    }

                    $unitPriceCents = $item->variant?->price_minor ?? $item->unit_price_cents ?? $product->price_cents;
                    $lineTotal = $unitPriceCents * $item->quantity;
                    $totalCents += $lineTotal;
                    $variantTitle = $item->variant?->title ?? $item->variant_label;
                    $orderItems[] = [
                        'product_id' => $product->id,
                        'variant_id' => $item->variant_id,
                        'product_name' => $variantTitle ? $product->name.' — '.$variantTitle : $product->name,
                        'special_instructions' => $item->special_instructions,
                        'quantity' => $item->quantity,
                        'unit_price_cents' => $unitPriceCents,
                        'line_total_cents' => $lineTotal,
                        'stock_deducted' => $item->variant_id !== null,
                    ];
                }

                $promotionResult = $this->promotionService->calculate(
                    $lockedCart,
                    isset($data['promotion_code']) ? (string) $data['promotion_code'] : null,
                );

                $order = Order::query()->create([
                    'user_id' => auth()->id(),
                    'uuid' => (string) Str::uuid(),
                    'idempotency_key' => $data['idempotency_key'],
                    'cart_session_id' => $lockedCart->session_id,
                    'customer_name' => $data['customer_name'],
                    'customer_email' => $data['customer_email'],
                    'customer_phone' => $data['customer_phone'],
                    'delivery_address' => $data['delivery_address'],
                    'status' => 'payment_pending',
                    'promotion_id' => $promotionResult['promotion']?->id,
                    'promotion_code' => $promotionResult['promotion']?->code,
                    'subtotal_cents' => $promotionResult['subtotal_cents'],
                    'discount_cents' => $promotionResult['discount_cents'],
                    'total_cents' => $promotionResult['total_cents'],
                ]);

                $order->items()->createMany($orderItems);

                if ($promotionResult['promotion'] !== null) {
                    $this->promotionService->redeem(
                        $promotionResult['promotion'],
                        $order->id,
                        $promotionResult['discount_cents'],
                    );
                }

                $this->inventoryService->reserve(
                    $reservationItems,
                    $order->id,
                    now()->addMinutes((int) config('services.paystack.reservation_minutes', 30)),
                );

                $order->payment()->create([
                    'idempotency_key' => hash('sha256', 'payment:'.$data['idempotency_key']),
                    'amount_cents' => $promotionResult['total_cents'],
                    'status' => 'pending',
                ]);

                $lockedCart->items()->delete();

                return $order;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $existingOrder = Order::query()->where('idempotency_key', $data['idempotency_key'])->first();

            if ($existingOrder?->cart_session_id === $cart->session_id) {
                return $existingOrder;
            }

            throw $exception;
        }
    }
}
