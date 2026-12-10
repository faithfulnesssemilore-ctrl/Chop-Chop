@extends('layouts.admin')

@section('title', 'Notifications')
@section('breadcrumb', 'Notifications')

@push('styles')
<style>
    .admin-notification-intro { display: flex; align-items: center; gap: 10px; }
    .admin-notification-mark { display: grid; width: 38px; height: 38px; place-items: center; border-radius: 7px; background: #eaf6ef; color: #237b57; }
    .admin-notification-form { padding: 19px; border: 1px solid #e7ece9; border-radius: 7px; background: #fbfcfb; }
    .admin-notification-feed { display: grid; gap: 9px; }
    .admin-notification-item { display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; align-items: start; gap: 12px; padding: 14px; border: 1px solid #e7ece9; border-radius: 7px; background: #fff; }
    .admin-notification-item-icon { display: grid; width: 32px; height: 32px; place-items: center; border-radius: 50%; background: #f5f1ed; color: #bd5a32; }
    .admin-notification-item h3 { margin: 0 0 5px; color: #17211d; font-size: 13px; font-weight: 700; }
    .admin-notification-item p { margin: 0 0 7px; color: #5e6963; font-size: 12px; line-height: 1.55; }
    .admin-notification-item time { color: #89938d; font-size: 10px; }
    .admin-notification-audience { color: #78827d; font-size: 10px; }
    @media (max-width: 600px) {
        .admin-notification-item { grid-template-columns: 30px minmax(0, 1fr); gap: 9px; }
        .admin-notification-audience { grid-column: 2; }
    }
</style>
@endpush

@section('content')
@if (session('status'))
    <div class="admin-alert" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
@endif
<section class="admin-panel">
    <div class="admin-panel-header">
        <div class="admin-notification-intro">
            <span class="admin-notification-mark" aria-hidden="true"><i class="fa-solid fa-bullhorn"></i></span>
            <div>
                <h2>Notifications</h2>
                <p class="admin-subtitle mb-0">Announcements and operational updates</p>
            </div>
        </div>
    </div>
    <div class="admin-panel-body">
        <form method="POST" action="{{ route('admin.notifications.store') }}" class="admin-form-grid admin-notification-form mb-4">
            @csrf
            <div class="admin-field">
                <label for="audience">Audience</label>
                <select id="audience" name="audience" required>
                    <option value="customers" @selected(old('audience') === 'customers')>Customers</option>
                    <option value="staff" @selected(old('audience') === 'staff')>Admins and super-admins</option>
                    <option value="all" @selected(old('audience') === 'all')>All active users</option>
                </select>
            </div>
            <div class="admin-field">
                <label for="title">Title</label>
                <input id="title" name="title" maxlength="120" value="{{ old('title') }}" required>
            </div>
            <div class="admin-field full">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="4" maxlength="2000" required>{{ old('message') }}</textarea>
            </div>
            <div class="admin-field full">
                <label for="notification-url">Optional destination</label>
                <input id="notification-url" name="url" type="url" maxlength="2048" value="{{ old('url') }}" placeholder="https://example.com/promotion">
            </div>
            <div class="admin-field full">
                <button type="submit" class="admin-button"><i class="fa-solid fa-bullhorn"></i> Send announcement</button>
            </div>
        </form>

        <h3 class="h6 mb-3">Recent alerts <span class="text-secondary fw-normal">({{ $notifications->total() }})</span></h3>
        <div class="admin-notification-feed">
            @forelse ($notifications as $notification)
                <article class="admin-notification-item">
                    <span class="admin-notification-item-icon" aria-hidden="true"><i class="fa-solid fa-bell"></i></span>
                    <div>
                        <h3>{{ $notification->data['title'] ?? 'Notification' }}</h3>
                        <p>{{ $notification->data['message'] ?? '' }}</p>
                        <time datetime="{{ $notification->created_at->toAtomString() }}">{{ $notification->created_at->format('M j, Y · g:i A') }}</time>
                    </div>
                    <span class="admin-notification-audience">{{ ($notification->data['kind'] ?? null) === 'campaign' ? 'Announcement' : 'System alert' }}</span>
                </article>
            @empty
                <div class="text-secondary">No alerts yet.</div>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
</section>
@endsection
