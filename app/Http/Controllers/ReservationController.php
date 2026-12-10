<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\OperationalAlert;
use App\Notifications\ReservationStatusChanged;
use Illuminate\Http\RedirectResponse;

final class ReservationController extends Controller
{
    public function store(StoreReservationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $items = Product::query()
            ->whereKey($validated['product_ids'] ?? [])
            ->where('status', 'active')
            ->where('is_active', true)
            ->get(['id', 'name', 'category', 'price_cents'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'price_cents' => $product->price_cents,
            ])
            ->all();

        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => trim((string) ($validated['phone'] ?? '')),
            'email' => strtolower($user->email),
            'guests' => $validated['guests'],
            'date' => $validated['date'],
            'time' => $validated['time'],
            'special_requests' => trim((string) ($validated['special_requests'] ?? '')),
            'items' => $items,
            'status' => 'pending',
        ]);

        $user->notify(new ReservationStatusChanged($reservation));

        foreach (User::role(['admin', 'super_admin'])->where('status', 'active')->get() as $admin) {
            $admin->notify(new OperationalAlert(
                'New reservation request',
                $reservation->name.' requested a reservation for '.$reservation->guests.' guests on '.$reservation->date->format('M j, Y').' at '.$reservation->time.'.',
                route('admin.reservations.index'),
            ));
        }

        return back()->with('success', 'Your reservation request has been received.');
    }
}
