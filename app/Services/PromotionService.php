<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PromotionService
{
    /** @return array{promotion: Promotion|null, subtotal_cents: int, discount_cents: int, total_cents: int} */
    public function calculate(Cart $cart, ?string $code = null): array
    {
        $subtotal = (int) $cart->items()->get()->sum(function ($item): int {
            $unitPrice = $item->variant?->price_minor ?? $item->unit_price_cents ?? $item->product->price_cents;

            return $unitPrice * $item->quantity;
        });

        if ($code === null || trim($code) === '') {
            return ['promotion' => null, 'subtotal_cents' => $subtotal, 'discount_cents' => 0, 'total_cents' => $subtotal];
        }

        $promotion = Promotion::query()
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->lockForUpdate()
            ->first();

        if ($promotion === null) {
            throw ValidationException::withMessages(['promotion_code' => 'That promotion code is invalid.']);
        }

        $this->validate($promotion, $subtotal);
        $discount = $promotion->type === 'percentage'
            ? (int) round($subtotal * $promotion->value / 100)
            : $promotion->value;

        if ($promotion->maximum_discount_cents !== null) {
            $discount = min($discount, $promotion->maximum_discount_cents);
        }

        $discount = min($discount, $subtotal);

        return [
            'promotion' => $promotion,
            'subtotal_cents' => $subtotal,
            'discount_cents' => $discount,
            'total_cents' => $subtotal - $discount,
        ];
    }

    public function redeem(Promotion $promotion, int $orderId, int $discountCents): void
    {
        DB::transaction(function () use ($promotion, $orderId, $discountCents): void {
            $locked = Promotion::query()->whereKey($promotion->id)->lockForUpdate()->firstOrFail();

            PromotionRedemption::query()->create([
                'promotion_id' => $locked->id,
                'user_id' => auth()->id(),
                'order_id' => $orderId,
                'discount_cents' => $discountCents,
            ]);
            $locked->increment('used_count');
        }, attempts: 3);
    }

    private function validate(Promotion $promotion, int $subtotalCents): void
    {
        $now = now();

        if (! $promotion->is_active
            || ($promotion->starts_at !== null && $now->lt($promotion->starts_at))
            || ($promotion->ends_at !== null && $now->gt($promotion->ends_at))) {
            throw ValidationException::withMessages(['promotion_code' => 'That promotion is not currently available.']);
        }

        if ($subtotalCents < $promotion->minimum_order_cents) {
            throw ValidationException::withMessages([
                'promotion_code' => 'This promotion requires a subtotal of at least ₦'.number_format($promotion->minimum_order_cents / 100, 2).'.',
            ]);
        }

        if ($promotion->usage_limit !== null && $promotion->used_count >= $promotion->usage_limit) {
            throw ValidationException::withMessages(['promotion_code' => 'That promotion has reached its usage limit.']);
        }

        if ($promotion->per_user_limit !== null) {
            $userId = auth()->id();
            if ($userId === null) {
                throw ValidationException::withMessages(['promotion_code' => 'Sign in to use this promotion.']);
            }

            $usedByUser = PromotionRedemption::query()
                ->where('promotion_id', $promotion->id)
                ->where('user_id', $userId)
                ->count();

            if ($usedByUser >= $promotion->per_user_limit) {
                throw ValidationException::withMessages(['promotion_code' => 'You have already used this promotion.']);
            }
        }
    }
}
