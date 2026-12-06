@extends('layouts.admin')

@section('title', 'Audit logs')
@section('breadcrumb', 'Audit logs')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Superadmin workspace</p>
        <h1>Audit logs</h1>
        <p class="admin-subtitle">Append-only records of privileged and operational changes.</p>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel-header">
        <h2>{{ number_format($logs->total()) }} records</h2>
        <form class="admin-search" method="GET" action="{{ route('admin.audit-logs.index') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Action, reason, resource" aria-label="Search audit logs">
            <select name="action" aria-label="Filter by action">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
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
            <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Target</th><th>Reason</th><th>Before / after</th><th>Request</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    @php($operator = data_get($log->changes, 'actor_identifier'))
                    <tr>
                        <td>{{ $log->created_at->format('M j, Y H:i:s') }}</td>
                        <td>{{ $log->actor?->email ?? ($operator ? 'CLI: '.$operator : 'System') }}</td>
                        <td>{{ $log->action }}</td>
                        <td>{{ $log->subject_type ? class_basename($log->subject_type) : '—' }}{{ $log->subject_id ? ' #'.$log->subject_id : '' }}</td>
                        <td>{{ $log->reason ?: '—' }}</td>
                        <td class="text-wrap" style="min-width: 240px">
                            <div><strong>Before:</strong> {{ json_encode($log->before_values ?? []) }}</div>
                            <div><strong>After:</strong> {{ json_encode($log->after_values ?? $log->changes ?? []) }}</div>
                        </td>
                        <td>{{ $log->ip_address ?: '—' }}<div class="text-secondary small text-wrap">{{ $log->user_agent }}</div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-secondary">No audit records match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())<div class="p-3">{{ $logs->links() }}</div>@endif
</section>
@endsection
