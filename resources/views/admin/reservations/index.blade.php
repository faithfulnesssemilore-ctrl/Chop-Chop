@extends('layouts.admin')

@section('title', 'Reservations')
@section('breadcrumb', 'Reservations')

@section('content')
<section class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2>Reservations</h2>
            <p class="admin-subtitle mb-0">Upcoming table requests and their current status.</p>
        </div>
    </div>
    <div class="admin-panel-body">
        <form method="GET" class="d-flex gap-2 mb-3">
            <label class="visually-hidden" for="reservation-status-filter">Status</label>
            <select id="reservation-status-filter" name="status" class="form-select" style="max-width:220px">
                <option value="">All statuses</option>
                @foreach (['pending', 'confirmed', 'seated', 'completed', 'cancelled', 'no_show', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->headline() }}</option>
                @endforeach
            </select>
            <button type="submit" class="admin-button secondary">Filter</button>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Guests</th>
                        <th>Selected items</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $reservation)
                        <tr>
                            <td>
                                <strong>{{ $reservation->name }}</strong>
                                <div class="small text-secondary">{{ $reservation->email }} · {{ $reservation->phone }}</div>
                            </td>
                            <td>
                                {{ $reservation->date->format('D, M j, Y') }}
                                <div class="small text-secondary">{{ $reservation->time }}</div>
                            </td>
                            <td>{{ $reservation->guests }}</td>
                            <td>
                                @if (! empty($reservation->items))
                                    {{ collect($reservation->items)->pluck('name')->join(', ') }}
                                @else
                                    <span class="text-secondary">None selected</span>
                                @endif
                            </td>
                            <td>{{ str($reservation->status)->headline() }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.reservations.status', $reservation) }}" class="d-flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="visually-hidden" for="reservation-status-{{ $reservation->id }}">New status</label>
                                    <select id="reservation-status-{{ $reservation->id }}" name="status" class="form-select form-select-sm" style="max-width:140px">
                                        @foreach (match ($reservation->status) {
                                            'pending' => ['confirmed', 'rejected', 'cancelled'],
                                            'confirmed' => ['seated', 'cancelled', 'no_show'],
                                            'seated' => ['completed', 'cancelled'],
                                            default => [],
                                        } as $status)
                                            <option value="{{ $status }}">{{ str($status)->headline() }}</option>
                                        @endforeach
                                    </select>
                                    @if ($reservation->status === 'pending')
                                        <input name="rejection_reason" class="form-control form-control-sm" maxlength="2000" placeholder="Reason (optional)">
                                    @endif
                                    @if ($reservation->status !== 'completed' && $reservation->status !== 'cancelled' && $reservation->status !== 'rejected' && $reservation->status !== 'no_show')
                                        <button type="submit" class="admin-button secondary">Update</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No reservations match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $reservations->links() }}
    </div>
</section>
@endsection
