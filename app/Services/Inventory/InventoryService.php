<?php

namespace App\Services\Inventory;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryReservationItem;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function getAvailableQuantity(int|string $variantId): int
    {
        $inventory = Inventory::query()->where('variant_id', $variantId)->first();

        return $inventory === null
            ? 0
            : $inventory->quantity_on_hand - $inventory->reserved_quantity;
    }

    /** @return Collection<int, Inventory> */
    public function getLowStockInventory(): Collection
    {
        return Inventory::query()
            ->with('variant')
            ->whereRaw('(quantity_on_hand - reserved_quantity) <= low_stock_threshold')
            ->get();
    }

    public function adjust(int|string $variantId, int $quantityDelta, string $reason, ?int $actorId): InventoryMovement
    {
        if ($quantityDelta === 0) {
            throw ValidationException::withMessages(['quantity_delta' => 'The quantity change cannot be zero.']);
        }

        return DB::transaction(function () use ($variantId, $quantityDelta, $reason, $actorId): InventoryMovement {
            $variant = ProductVariant::query()->whereKey($variantId)->lockForUpdate()->firstOrFail();
            $inventory = Inventory::query()->firstOrCreate(
                ['variant_id' => $variant->id],
                ['quantity_on_hand' => 0, 'reserved_quantity' => 0, 'low_stock_threshold' => 5],
            );

            $inventory = Inventory::query()->whereKey($inventory->id)->lockForUpdate()->firstOrFail();
            $newQuantity = $inventory->quantity_on_hand + $quantityDelta;

            if ($newQuantity < $inventory->reserved_quantity) {
                throw ValidationException::withMessages([
                    'quantity_delta' => 'The adjustment would make available stock negative.',
                ]);
            }

            $inventory->update(['quantity_on_hand' => $newQuantity]);

            return InventoryMovement::query()->create([
                'variant_id' => $variant->id,
                'movement_type' => 'manual_adjustment',
                'quantity' => $quantityDelta,
                'reason' => $reason,
                'actor_id' => $actorId,
            ]);
        }, attempts: 3);
    }

    /** @param array<int, array{variant_id: int|string, quantity: int}> $items */
    public function reserve(array $items, ?int $orderId = null, ?\DateTimeInterface $expiresAt = null): InventoryReservation
    {
        return DB::transaction(function () use ($items, $orderId, $expiresAt): InventoryReservation {
            $reservation = InventoryReservation::query()->create([
                'id' => (string) Str::uuid(),
                'order_id' => $orderId,
                'status' => 'active',
                'expires_at' => $expiresAt?->format('Y-m-d H:i:s') ?? now()->addMinutes(15),
            ]);

            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];
                if ($quantity < 1) {
                    throw ValidationException::withMessages(['quantity' => 'Reservation quantity must be positive.']);
                }

                $inventory = Inventory::query()
                    ->where('variant_id', $item['variant_id'])
                    ->lockForUpdate()
                    ->first();

                if ($inventory === null) {
                    throw ValidationException::withMessages(['variant_id' => 'This variant has no inventory record.']);
                }

                $available = $inventory->quantity_on_hand - $inventory->reserved_quantity;
                if ($available < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Insufficient stock is available.']);
                }

                $inventory->increment('reserved_quantity', $quantity);
                InventoryReservationItem::query()->create([
                    'reservation_id' => $reservation->id,
                    'variant_id' => $item['variant_id'],
                    'quantity' => $quantity,
                ]);
            }

            return $reservation->fresh('items');
        }, attempts: 3);
    }

    public function release(string $reservationId, string $reason): void
    {
        DB::transaction(function () use ($reservationId, $reason): void {
            $reservation = InventoryReservation::query()->whereKey($reservationId)->lockForUpdate()->firstOrFail();

            if ($reservation->status !== 'active') {
                return;
            }

            foreach ($reservation->items()->lockForUpdate()->get() as $item) {
                $inventory = Inventory::query()->where('variant_id', $item->variant_id)->lockForUpdate()->firstOrFail();
                $inventory->decrement('reserved_quantity', $item->quantity);

                InventoryMovement::query()->create([
                    'variant_id' => $item->variant_id,
                    'movement_type' => 'reservation_released',
                    'quantity' => 0,
                    'reference_type' => InventoryReservation::class,
                    'reference_id' => $reservation->id,
                    'reason' => $reason,
                    'actor_id' => null,
                ]);
            }

            $reservation->update(['status' => 'released']);
        }, attempts: 3);
    }

    public function confirm(string $reservationId): InventoryReservation
    {
        return DB::transaction(function () use ($reservationId): InventoryReservation {
            $reservation = InventoryReservation::query()->whereKey($reservationId)->lockForUpdate()->firstOrFail();

            if ($reservation->status === 'confirmed') {
                return $reservation->fresh('items');
            }

            if ($reservation->status !== 'active') {
                throw ValidationException::withMessages(['reservation' => 'Only active reservations can be confirmed.']);
            }

            foreach ($reservation->items()->lockForUpdate()->get() as $item) {
                $inventory = Inventory::query()->where('variant_id', $item->variant_id)->lockForUpdate()->firstOrFail();

                if ($inventory->reserved_quantity < $item->quantity
                    || $inventory->quantity_on_hand < $item->quantity) {
                    throw ValidationException::withMessages(['reservation' => 'The reservation can no longer be reconciled.']);
                }

                $inventory->decrement('quantity_on_hand', $item->quantity);
                $inventory->decrement('reserved_quantity', $item->quantity);

                InventoryMovement::query()->create([
                    'variant_id' => $item->variant_id,
                    'movement_type' => 'reservation_confirmed',
                    'quantity' => -$item->quantity,
                    'reference_type' => InventoryReservation::class,
                    'reference_id' => $reservation->id,
                    'reason' => 'Paid inventory was confirmed.',
                    'actor_id' => null,
                ]);
            }

            $reservation->update(['status' => 'confirmed']);

            return $reservation->fresh('items');
        }, attempts: 3);
    }

    public function confirmLegacyProductStock(Order $order): bool
    {
        $items = $order->items()
            ->whereNull('variant_id')
            ->where('stock_deducted', false)
            ->orderBy('product_id')
            ->get();

        if ($items->isEmpty()) {
            return true;
        }

        $products = Product::query()
            ->whereKey($items->pluck('product_id')->filter()->unique())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get($item->product_id);

            if ($product === null || $product->stock_quantity < $item->quantity) {
                return false;
            }
        }

        foreach ($items as $item) {
            $products->get($item->product_id)->decrement('stock_quantity', $item->quantity);
            $item->update(['stock_deducted' => true]);
        }

        return true;
    }

    public function releaseExpiredReservations(): int
    {
        return DB::transaction(function (): int {
            $released = 0;

            InventoryReservation::query()
                ->where('status', 'active')
                ->where('expires_at', '<=', now())
                ->with(['items', 'order.items', 'order.payment'])
                ->lockForUpdate()
                ->eachById(function (InventoryReservation $reservation) use (&$released): void {
                    foreach ($reservation->items as $item) {
                        $inventory = Inventory::query()->where('variant_id', $item->variant_id)->lockForUpdate()->first();

                        if ($inventory !== null) {
                            $inventory->decrement('reserved_quantity', $item->quantity);
                        }

                        InventoryMovement::query()->create([
                            'variant_id' => $item->variant_id,
                            'movement_type' => 'reservation_expired',
                            'quantity' => 0,
                            'reference_type' => InventoryReservation::class,
                            'reference_id' => (string) $reservation->id,
                            'reason' => 'Inventory reservation expired.',
                            'actor_id' => null,
                        ]);
                    }

                    $order = $reservation->order;
                    if ($order !== null && $order->payment?->status !== 'paid') {
                        foreach ($order->items->whereNull('variant_id')->where('stock_deducted', true) as $orderItem) {
                            if ($orderItem->product_id !== null) {
                                Product::query()->whereKey($orderItem->product_id)->increment('stock_quantity', $orderItem->quantity);
                            }
                            $orderItem->update(['stock_deducted' => false]);
                        }

                        if ($order->payment !== null) {
                            $order->payment->update(['status' => 'expired']);
                            $order->payment->attempts()
                                ->where('status', 'pending')
                                ->update(['status' => 'expired']);
                        }
                        if ($order->status === 'payment_pending') {
                            OrderStatusHistory::query()->create([
                                'order_id' => $order->id,
                                'from_status' => $order->status,
                                'to_status' => 'payment_expired',
                                'actor_id' => null,
                                'reason' => 'Payment and inventory reservation expired.',
                            ]);
                            $order->update(['status' => 'payment_expired']);
                        }
                    }

                    $reservation->update(['status' => 'expired']);
                    $released++;
                });

            return $released;
        }, attempts: 3);
    }
}
