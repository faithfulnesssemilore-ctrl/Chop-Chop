<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $sixMonthsAgo = now()->subMonths(5)->startOfMonth();
        $paidPayments = Payment::query()
            ->where('status', 'paid')
            ->where('created_at', '>=', $sixMonthsAgo)
            ->get(['amount_cents', 'created_at']);

        $salesSeries = collect(range(5, 0))->map(function (int $monthsAgo) use ($paidPayments): array {
            $month = now()->subMonths($monthsAgo)->startOfMonth();
            $amountCents = $paidPayments
                ->filter(fn (Payment $payment): bool => $payment->created_at->isSameMonth($month))
                ->sum('amount_cents');

            return [
                'label' => $month->format('M'),
                'amount' => $amountCents / 100,
            ];
        })->all();

        $orderStatusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $orderTotal = max(1, (int) $orderStatusCounts->sum());

        return view('admin.dashboard', [
            'grossSales' => $paidPayments
                ->filter(fn (Payment $payment): bool => $payment->created_at->isSameMonth(now()))
                ->sum('amount_cents') / 100,
            'orderCount' => Order::query()->count(),
            'productCount' => Product::query()->count(),
            'customerCount' => User::role('customer')->count(),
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
            'recentOrders' => Order::query()->latest()->limit(6)->get()->map(fn (Order $order): array => [
                'number' => '#'.$order->id,
                'customer' => $order->customer_name,
                'date' => $order->created_at->format('M j, Y'),
                'status' => $order->status,
                'total' => $order->total_cents / 100,
            ]),
            'recentProducts' => Product::query()->latest()->limit(6)->get()->map(fn (Product $product): array => [
                'name' => $product->name,
                'category' => $product->category,
                'price' => $product->price_cents / 100,
                'stock' => $product->stock_quantity,
            ]),
        ]);
    }
}
