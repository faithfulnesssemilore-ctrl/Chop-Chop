<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use App\Services\Payments\PaystackPaymentService;
use App\Services\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CartController extends Controller
{
    public function show(Request $request, PaystackPaymentService $paystack, PromotionService $promotions): View
    {
        $cart = $this->resolveCart($request);
        $checkoutKey = $request->session()->get('checkout_idempotency_key');
        $cartItems = $cart->items()->with(['product', 'variant'])->get();

        $cartItems->each(function ($item): void {
            $item->setAttribute(
                'display_unit_price_cents',
                $item->variant?->price_minor ?? $item->unit_price_cents ?? $item->product->price_cents,
            );
        });

        if ($checkoutKey === null) {
            $checkoutKey = (string) Str::uuid();
            $request->session()->put('checkout_idempotency_key', $checkoutKey);
        }

        $promotionCode = $request->session()->get('promotion_code');
        $promotionResult = $promotions->calculate($cart, is_string($promotionCode) ? $promotionCode : null);

        return view('pages.cart', [
            'cartItems' => $cartItems,
            'cartItemCount' => $cartItems->sum('quantity'),
            'cartTotalCents' => $promotionResult['subtotal_cents'],
            'promotionCode' => $promotionResult['promotion']?->code,
            'discountCents' => $promotionResult['discount_cents'],
            'checkoutTotalCents' => $promotionResult['total_cents'],
            'checkoutKey' => $checkoutKey,
            'paystackConfigured' => $paystack->isConfigured(),
            'savedAddresses' => $request->user()?->addresses()->orderByDesc('is_default')->get() ?? collect(),
        ]);
    }

    public function applyPromotion(Request $request, PromotionService $promotions): RedirectResponse
    {
        $validated = $request->validate([
            'promotion_code' => ['required', 'string', 'max:50'],
        ]);

        $cart = $this->resolveCart($request);
        $promotionResult = $promotions->calculate($cart, $validated['promotion_code']);
        $request->session()->put('promotion_code', $promotionResult['promotion']->code);

        return to_route('cart.show')->with('status', 'Promotion applied.');
    }

    public function removePromotion(Request $request): RedirectResponse
    {
        $request->session()->forget('promotion_code');

        return to_route('cart.show')->with('status', 'Promotion removed.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_slug' => ['required', 'string', 'exists:products,slug'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'special_instructions' => ['nullable', 'string', 'max:300'],
        ]);

        $product = Product::query()
            ->where('slug', $validated['product_slug'])
            ->where('status', 'active')
            ->where('is_active', true)
            ->firstOrFail();
        $variant = null;
        if (isset($validated['variant_id'])) {
            $variant = $product->variants()
                ->whereKey($validated['variant_id'])
                ->where('is_active', true)
                ->first();
            abort_if($variant === null, 404);
        } elseif ($product->variants()->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'variant_id' => 'Choose an available product configuration.',
            ]);
        }

        $unitPriceCents = $variant?->price_minor ?? $product->price_cents;
        $variantLabel = $variant?->title;

        $cart = $this->resolveCart($request);
        $itemQuery = $cart->items()->where('product_id', $product->id);
        $variant === null
            ? $itemQuery->whereNull('variant_id')
            : $itemQuery->where('variant_id', $variant->id);
        $item = $itemQuery->first();
        $quantity = ($item?->quantity ?? 0) + $validated['quantity'];

        $availableQuantity = $variant === null
            ? $product->stock_quantity
            : ($variant->inventory?->available_quantity ?? 0);

        if ($quantity > $availableQuantity) {
            throw ValidationException::withMessages([
                'quantity' => 'There is not enough stock available for that quantity.',
            ]);
        }

        $specialInstructions = trim((string) ($validated['special_instructions'] ?? ''));

        $cart->items()->updateOrCreate(
            ['product_id' => $product->id, 'variant_id' => $variant?->id],
            [
                'quantity' => $quantity,
                'variant_label' => $variantLabel,
                'unit_price_cents' => $unitPriceCents,
                'special_instructions' => $specialInstructions !== '' ? $specialInstructions : null,
            ],
        );

        return response()->json([
            'count' => $cart->items()->sum('quantity'),
            'cart_url' => route('cart.show'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $cart = $this->resolveCart($request);
        $item = $cart->items()->where('product_id', $product->id)->firstOrFail();

        return $this->updateItem($request, $item);
    }

    public function updateLineItem(Request $request, CartItem $cartItem): RedirectResponse
    {
        $item = $this->resolveCart($request)->items()->whereKey($cartItem->id)->firstOrFail();

        return $this->updateItem($request, $item);
    }

    private function updateItem(Request $request, CartItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'special_instructions' => ['nullable', 'string', 'max:300'],
        ]);

        $product = $item->product;
        $availableQuantity = $item->variant_id === null
            ? $product->stock_quantity
            : ($item->variant?->inventory?->available_quantity ?? 0);

        if ($validated['quantity'] > $availableQuantity
            || ! $product->is_active
            || $product->status !== 'active'
            || ($item->variant_id !== null && ! $item->variant?->is_active)) {
            throw ValidationException::withMessages([
                'quantity' => 'There is not enough stock available for that quantity.',
            ]);
        }

        $specialInstructions = trim((string) ($validated['special_instructions'] ?? ''));
        $item->update([
            'quantity' => $validated['quantity'],
            'special_instructions' => $specialInstructions !== '' ? $specialInstructions : null,
        ]);

        return to_route('cart.show');
    }

    public function destroyLineItem(Request $request, CartItem $cartItem): RedirectResponse
    {
        $this->resolveCart($request)->items()->whereKey($cartItem->id)->firstOrFail()->delete();

        return to_route('cart.show');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $this->resolveCart($request);
        $cart->items()->where('product_id', $product->id)->delete();

        return to_route('cart.show');
    }

    private function resolveCart(Request $request): Cart
    {
        return app(CartService::class)->resolve($request);
    }
}
