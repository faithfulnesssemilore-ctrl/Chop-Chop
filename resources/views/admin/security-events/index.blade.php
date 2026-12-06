<div>
    <!-- The best way to take care of the future is to take care of the present moment. - Thich Nhat Hanh -->
@extends('layouts.admin')

@section('title', 'Security events')
@section('breadcrumb', 'Security events')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Superadmin workspace</p>
        <h1>Security events</h1>
        <p class="admin-subtitle">Review recorded privileged account and session actions.</p>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel-header">
        <h2>{{ number_format($events->total()) }} events</h2>
        <form class="admin-search" method="GET" action="{{ route('admin.security-events.index') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Event, actor, reason" aria-label="Search security events">
            <select name="event" aria-label="Filter by event">
                <option value="">All events</option>
                @foreach ($eventTypes as $eventType)
                    <option value="{{ $eventType }}" @selected(request('event') === $eventType)>{{ $eventType }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" aria-label="From date">
            <input type="date" name="to" value="{{ request('to') }}" aria-label="To date">
            <button class="admin-button secondary" type="submit">Filter</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>When</th><th>Event</th><th>Actor</th><th>Source</th><th>Target</th><th>Reason</th></tr></thead>
            <tbody>
                @forelse ($events as $event)
                    @php($metadata = $event->metadata)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('M j, Y H:i:s') }}</td>
                        <td>{{ $event->event }}</td>
                        <td>{{ $event->actor_email ?? 'System' }}</td>
                        <td>{{ $event->type }}<div class="text-secondary small">{{ $event->ip_address }}</div></td>
                        <td>{{ isset($metadata['subject_type']) ? class_basename($metadata['subject_type']) : '—' }}{{ isset($metadata['subject_id']) ? ' #'.$metadata['subject_id'] : '' }}</td>
                        <td>{{ $metadata['reason'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-secondary">No security events match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($events->hasPages())<div class="p-3">{{ $events->links() }}</div>@endif
</section>
@endsection
