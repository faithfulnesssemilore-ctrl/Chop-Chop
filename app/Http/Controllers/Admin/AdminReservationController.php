<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Notifications\ReservationStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReservationController extends Controller
{
    public function index(Request $request): View
    {
        $reservations = Reservation::query()
            ->with(['user', 'confirmedBy'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('time')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reservations.index', compact('reservations'));
    }

    public function updateStatus(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,confirmed,seated,completed,cancelled,no_show,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $allowed = match ($reservation->status) {
            'pending' => ['confirmed', 'rejected', 'cancelled'],
            'confirmed' => ['seated', 'cancelled', 'no_show'],
            'seated' => ['completed', 'cancelled'],
            default => [],
        };

        abort_unless(in_array($validated['status'], $allowed, true), 422);

        $reservation->update([
            'status' => $validated['status'],
            'confirmed_by' => $request->user()->id,
            'confirmed_at' => $validated['status'] === 'confirmed' ? now() : $reservation->confirmed_at,
            'cancelled_at' => in_array($validated['status'], ['cancelled', 'rejected'], true) ? now() : $reservation->cancelled_at,
            'rejection_reason' => trim((string) ($validated['rejection_reason'] ?? '')) ?: null,
        ]);

        if ($reservation->user_id !== null) {
            $reservation->user()->first()?->notify(new ReservationStatusChanged($reservation->refresh()));
        }

        return back()->with('status', 'Reservation status updated.');
    }
}
