<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    private const ORDER_STATUSES = [
        'payment_pending',
        'pending_payment',
        'pending',
        'paid',
        'processing',
        'ready_for_pickup',
        'out_for_delivery',
        'completed',
        'cancelled',
        'failed',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::in(self::ORDER_STATUSES)],
        ]);

        $orders = Order::query()
            ->with('payment')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('uuid', 'like', '%'.$search.'%')
                        ->orWhere('customer_name', 'like', '%'.$search.'%')
                        ->orWhere('customer_email', 'like', '%'.$search.'%')
                        ->orWhere('customer_phone', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => self::ORDER_STATUSES,
        ]);
    }

    public function show(Order $order, OrderService $orders): View
    {
        $order->load(['items', 'payment', 'statusHistories.actor']);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => $orders->nextStatusesForAdmin($order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        $validated = $request->validated();

        $orders->transitionForAdmin(
            $order,
            $validated['status'],
            $request->user(),
            $validated['reason'] ?? null,
        );

        return back()->with('status', 'Order status updated.');
    }
}
