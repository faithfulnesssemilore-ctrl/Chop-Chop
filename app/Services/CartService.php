<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CartService
{
    public function resolve(Request $request): Cart
    {
        if ($request->user()) {
            return DB::transaction(function () use ($request): Cart {
                $canonical = Cart::query()
                    ->where('user_id', $request->user()->id)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if ($canonical === null) {
                    $guestCart = Cart::query()
                        ->where('session_id', $request->session()->getId())
                        ->whereNull('user_id')
                        ->lockForUpdate()
                        ->first();

                    if ($guestCart !== null) {
                        $guestCart->update(['user_id' => $request->user()->id]);
                        $canonical = $guestCart;
                    }
                }

                if ($canonical === null) {
                    $canonical = Cart::query()->create([
                        'session_id' => $request->session()->getId(),
                        'user_id' => $request->user()->id,
                    ]);
                }

                $duplicates = Cart::query()
                    ->where('user_id', $request->user()->id)
                    ->whereKeyNot($canonical->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($duplicates as $duplicate) {
                    foreach ($duplicate->items()->lockForUpdate()->get() as $item) {
                        $this->mergeItem($canonical, $item);
                    }
                    $duplicate->delete();
                }

                return $canonical;
            }, attempts: 3);
        }

        return Cart::query()->firstOrCreate([
            'session_id' => $request->session()->getId(),
        ], [
            'user_id' => null,
        ]);
    }

    public function count(Request $request): int
    {
        $query = Cart::query()->with('items');

        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        } elseif ($request->hasSession()) {
            $query->where('session_id', $request->session()->getId());
        } else {
            return 0;
        }

        return (int) $query->get()->sum(fn (Cart $cart): int => $cart->items->sum('quantity'));
    }

    private function mergeItem(Cart $canonical, CartItem $item): void
    {
        $matching = $canonical->items()
            ->where('product_id', $item->product_id)
            ->where('variant_id', $item->variant_id)
            ->first();

        if ($matching === null) {
            $item->update(['cart_id' => $canonical->id]);

            return;
        }

        $instructions = array_values(array_unique(array_filter([
            trim((string) $matching->special_instructions),
            trim((string) $item->special_instructions),
        ])));

        $matching->update([
            'quantity' => $matching->quantity + $item->quantity,
            'special_instructions' => $instructions === [] ? null : implode("\n", $instructions),
        ]);
        $item->delete();
    }
}
