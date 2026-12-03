<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CartController extends Controller
{
    public function show(Request $request): View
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

        return view('pages.cart', [
            'cartItems' => $cartItems,
            'cartItemCount' => $cartItems->sum('quantity'),
            'cartTotalCents' => $cartItems->sum(fn ($item): int => $item->display_unit_price_cents * $item->quantity),
            'checkoutKey' => $checkoutKey,
            'savedAddresses' => $request->user()?->addresses()->orderByDesc('is_default')->get() ?? collect(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_slug' => ['required', 'string', 'exists:products,slug'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'size' => ['nullable', 'string', 'in:personal,medium,large,party'],
            'crust' => ['nullable', 'string', 'in:hand-tossed,thin-crispy,stuffed-cheese,gluten-free'],
            'special_instructions' => ['nullable', 'string', 'max:300'],
        ]);

        $product = Product::query()
            ->where('slug', $validated['product_slug'])
            ->where('status', 'active')
            ->where('is_active', true)
            ->firstOrFail();
        $size = $validated['size'] ?? 'medium';
        $crust = $validated['crust'] ?? 'hand-tossed';
        $sizeDeltaCents = match ($size) {
            'personal' => -400,
            'large' => 400,
            'party' => 900,
            default => 0,
        };
        $crustSurchargeCents = match ($crust) {
            'stuffed-cheese' => 350,
            'gluten-free' => 300,
            default => 0,
        };
        $variant = null;
        if (isset($validated['variant_id'])) {
            $variant = $product->variants()
                ->whereKey($validated['variant_id'])
                ->where('is_active', true)
                ->first();
            abort_if($variant === null, 404);
        } else {
            $variant = $product->variants()
                ->where('is_active', true)
                ->get()
                ->first(function (ProductVariant $candidate) use ($size, $crust): bool {
                    $attributes = $candidate->attributes ?? [];

                    return ($attributes['size'] ?? null) === ucfirst(str_replace('-', ' ', $size))
                        && ($attributes['crust'] ?? null) === match ($crust) {
                            'thin-crispy' => 'Thin Crispy',
                            'stuffed-cheese' => 'Stuffed',
                            'gluten-free' => 'Gluten-Free',
                            default => 'Classic',
                        };
                });

            if ($variant === null && $product->variants()->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Choose an available product configuration.',
                ]);
            }
        }

        $unitPriceCents = $variant ? $variant->price_minor : max(100, $product->price_cents + $sizeDeltaCents + $crustSurchargeCents);
        $variantLabel = $variant?->title ?? $this->variantLabel($size, $crust);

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

    private function variantLabel(string $size, string $crust): string
    {
        $sizes = [
            'personal' => '10-inch Personal',
            'medium' => '12-inch Medium',
            'large' => '14-inch Large',
            'party' => '16-inch Party XL',
        ];
        $crusts = [
            'hand-tossed' => 'Classic Hand-Tossed',
            'thin-crispy' => 'Thin & Crispy',
            'stuffed-cheese' => 'Stuffed Cheese Crust',
            'gluten-free' => 'Gluten-Free Cauliflower',
        ];

        return $sizes[$size].' • '.$crusts[$crust];
    }

    private function resolveCart(Request $request): Cart
    {
        if ($request->user()) {
            $cart = Cart::query()
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->first();

            if ($cart) {
                return $cart;
            }
        }

        $cart = Cart::firstOrCreate(
            ['session_id' => $request->session()->getId()],
            ['user_id' => $request->user()?->id],
        );

        if ($request->user() && $cart->user_id !== $request->user()->id) {
            $cart->update(['user_id' => $request->user()->id]);
        }

        return $cart;
    }
}
