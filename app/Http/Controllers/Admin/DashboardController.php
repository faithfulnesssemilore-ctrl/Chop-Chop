<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $tomorrowStart = $todayStart->copy()->addDay();
        $user = auth()->user();
        $canManageOrders = $user?->can('manage_orders') ?? false;
        $canManageInventory = $user?->can('manage_inventory') ?? false;

        $todayPaidCents = $canManageOrders
            ? Payment::query()
                ->where('status', 'paid')
                ->where('paid_at', '>=', $todayStart)
                ->where('paid_at', '<', $tomorrowStart)
                ->sum('amount_cents')
            : null;

        $salesSeries = $canManageOrders
            ? collect(range(5, 0))->map(function (int $monthsAgo) use ($now): array {
                $month = $now->copy()->subMonths($monthsAgo)->startOfMonth();
                $amountCents = Payment::query()
                    ->where('status', 'paid')
                    ->where('paid_at', '>=', $month)
                    ->where('paid_at', '<', $month->copy()->addMonth())
                    ->sum('amount_cents');

                return [
                    'label' => $month->format('M'),
                    'amount' => $amountCents / 100,
                ];
            })->all()
            : [];

        $orderStatusCounts = $canManageOrders
            ? Order::query()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
            : collect();
        $orderTotal = max(1, (int) $orderStatusCounts->sum());

        $lowStockInventory = $canManageInventory
            ? Inventory::query()
                ->with(['variant.product'])
                ->whereHas('variant', fn ($query) => $query->where('is_active', true))
                ->whereRaw('(quantity_on_hand - reserved_quantity) <= low_stock_threshold')
            : null;

        $lowStockCount = $lowStockInventory === null ? null : (clone $lowStockInventory)->count();
        $lowStockVariants = $lowStockInventory === null
            ? collect()
            : $lowStockInventory
                ->orderByRaw('(quantity_on_hand - reserved_quantity) asc')
                ->limit(5)
                ->get();

        return view('admin.dashboard', [
            'todayPaidSales' => $todayPaidCents === null ? null : $todayPaidCents / 100,
            'ordersToday' => $canManageOrders
                ? Order::query()->where('created_at', '>=', $todayStart)->where('created_at', '<', $tomorrowStart)->count()
                : null,
            'ordersToProcess' => $canManageOrders ? Order::query()->where('status', 'paid')->count() : null,
            'lowStockCount' => $lowStockCount,
            'lowStockVariants' => $lowStockVariants,
            'salesSeries' => $salesSeries,
            'orderStatuses' => $orderStatusCounts->map(function (int $count, string $status) use ($orderTotal): array {
                return [
                    'label' => str($status)->replace('_', ' ')->title()->toString(),
                    'count' => $count,
                    'percentage' => ($count / $orderTotal) * 100,
                    'tone' => match ($status) {
                        'paid', 'completed' => 'green',
                        'payment_pending', 'pending' => 'gold',
                        'cancelled', 'failed' => 'orange',
                        default => 'blue',
                    },
                ];
            })->values(),
            'recentOrders' => $canManageOrders ? Order::query()->latest()->limit(6)->get()->map(fn (Order $order): array => [
                'number' => '#'.$order->id,
                'customer' => $order->customer_name,
                'date' => $order->created_at->format('M j, Y'),
                'status' => $order->status,
                'total' => $order->total_cents / 100,
            ]) : collect(),
        ]);
    }
}
