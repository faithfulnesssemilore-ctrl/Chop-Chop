<?php

namespace App\Listeners;

use App\Models\Cart;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AttachGuestCartAfterLogin
{
    public function __construct(private Request $request) {}

    public function handle(Login $event): void
    {
        if (! $this->request->hasSession()) {
            return;
        }

        $guestSessionId = $this->request->session()->pull('pending_guest_cart_session_id');

        if (! is_string($guestSessionId) || $guestSessionId === '') {
            return;
        }

        DB::transaction(function () use ($event, $guestSessionId): void {
            $guestCart = Cart::query()
                ->where('session_id', $guestSessionId)
                ->whereNull('user_id')
                ->lockForUpdate()
                ->first();

            if ($guestCart === null) {
                return;
            }

            $customerCart = Cart::query()
                ->where('user_id', $event->user->getAuthIdentifier())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($customerCart === null) {
                $guestCart->update(['user_id' => $event->user->getAuthIdentifier()]);

                return;
            }

            foreach ($guestCart->items()->lockForUpdate()->get() as $guestItem) {
                $itemQuery = $customerCart->items()->where('product_id', $guestItem->product_id);
                $existingItem = $guestItem->variant_id === null
                    ? $itemQuery->whereNull('variant_id')->first()
                    : $itemQuery->where('variant_id', $guestItem->variant_id)->first();

                if ($existingItem === null) {
                    $guestItem->update(['cart_id' => $customerCart->id]);

                    continue;
                }

                $instructions = array_values(array_unique(array_filter([
                    trim((string) $existingItem->special_instructions),
                    trim((string) $guestItem->special_instructions),
                ])));

                $existingItem->update([
                    'quantity' => $existingItem->quantity + $guestItem->quantity,
                    'special_instructions' => $instructions === [] ? null : implode("\n", $instructions),
                ]);
                $guestItem->delete();
            }

            $guestCart->delete();
        });
    }
}
