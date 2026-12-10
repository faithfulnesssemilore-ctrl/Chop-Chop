<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** @var array<string, array<int, string>> */
    private const ADMIN_TRANSITIONS = [
        'payment_pending' => [],
        'pending_payment' => [],
        'paid' => ['processing'],
        'processing' => ['ready_for_pickup'],
        'ready_for_pickup' => ['out_for_delivery', 'completed'],
        'out_for_delivery' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    /** @return array<int, string> */
    public function nextStatusesForAdmin(Order $order): array
    {
        return self::ADMIN_TRANSITIONS[$order->status] ?? [];
    }

    public function transitionForAdmin(Order $order, string $nextStatus, User $actor, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $nextStatus, $actor, $reason): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $allowedTransitions = self::ADMIN_TRANSITIONS[$lockedOrder->status] ?? [];

            if (! in_array($nextStatus, $allowedTransitions, true)) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot transition from '.$lockedOrder->status.' to '.$nextStatus.'.',
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'from_status' => $lockedOrder->status,
                'to_status' => $nextStatus,
                'actor_id' => $actor->id,
                'reason' => $reason,
            ]);

            $lockedOrder->update(['status' => $nextStatus]);
            $lockedOrder = $lockedOrder->refresh();

            if ($lockedOrder->user_id !== null) {
                $lockedOrder->user()->first()?->notify(new OrderStatusChanged($lockedOrder, $nextStatus));
            }

            return $lockedOrder;
        }, attempts: 3);
    }
}
