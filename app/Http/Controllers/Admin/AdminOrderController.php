<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;

class AdminOrderController extends Controller
{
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
