@extends('layouts.app')

@section('title', 'Notifications')

@push('styles')
<style>
    .account-notification-page { padding: 46px 0 64px; background: #f4f7f5; }
    .account-notification-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
    .account-notification-eyebrow { margin: 0 0 7px; color: #b94f2a; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
    .account-notification-header h1 { margin: 0; color: #173c2f; font: 700 30px/1.2 "Playfair Display", Georgia, serif; }
    .account-notification-count { display: inline-flex; align-items: center; gap: 7px; margin-top: 9px; color: #64736a; font-size: 13px; }
    .account-notification-count strong { color: #b94f2a; }
    .account-notification-list { display: grid; gap: 10px; }
    .account-notification-item { display: grid; grid-template-columns: 42px minmax(0, 1fr) auto; align-items: start; gap: 15px; padding: 19px 20px; border: 1px solid #e0e9e3; border-radius: 8px; background: #fff; }
    .account-notification-item.is-unread { border-left: 3px solid #c9532a; }
    .account-notification-icon { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 50%; background: #eaf3ed; color: #174c3c; }
    .account-notification-copy h2 { margin: 0 0 5px; color: #20372d; font-size: 15px; font-weight: 700; }
    .account-notification-copy p { margin: 0 0 8px; color: #5e6d64; font-size: 13px; line-height: 1.55; }
    .account-notification-copy time { color: #89958e; font-size: 11px; }
    .account-notification-new { display: inline-flex; align-items: center; gap: 6px; color: #b94f2a; font-size: 11px; font-weight: 700; }
    .account-notification-new::before { width: 7px; height: 7px; border-radius: 50%; background: currentColor; content: ""; }
    .account-notification-action { display: inline-flex; min-height: 36px; align-items: center; justify-content: center; gap: 7px; padding: 0 11px; border: 1px solid #dce5df; border-radius: 5px; background: #fff; color: #285d48; font-size: 12px; font-weight: 700; }
    .account-notification-action:hover { border-color: #285d48; background: #f5faf6; color: #174c3c; }
    .account-notification-empty { padding: 38px 20px; border: 1px dashed #cbd9d0; border-radius: 8px; background: #fff; color: #718078; text-align: center; }
    .account-notification-empty i { display: block; margin-bottom: 10px; color: #61816e; font-size: 22px; }
    .account-notification-empty p { margin: 0; font-size: 13px; }
    .account-notification-header form { margin: 0; }
    .account-notification-mark-all { min-height: 38px; padding: 0 13px; border: 1px solid #174c3c; border-radius: 5px; background: #174c3c; color: #fff; font-size: 12px; font-weight: 700; }
    .account-notification-mark-all:hover { background: #103b2e; }
    @media (max-width: 600px) {
        .account-notification-page { padding: 32px 0 44px; }
        .account-notification-header { align-items: flex-start; flex-direction: column; }
        .account-notification-item { grid-template-columns: 36px minmax(0, 1fr); gap: 12px; padding: 16px; }
        .account-notification-icon { width: 36px; height: 36px; }
        .account-notification-new { grid-column: 2; grid-row: 1; justify-self: end; }
        .account-notification-copy { grid-column: 2; }
        .account-notification-item form { grid-column: 2; }
    }
</style>
@endpush

@section('content')
<section class="account-notification-page">
    <div class="container">
        <header class="account-notification-header">
            <div>
                <p class="account-notification-eyebrow">My account</p>
                <h1>Notifications</h1>
                <span class="account-notification-count">
                    <strong>{{ $notifications->total() }}</strong> updates
                    @if ($notifications->total() > 0)
                        <span aria-hidden="true">·</span> {{ $notifications->whereNull('read_at')->count() }} unread on this page
                    @endif
                </span>
            </div>
            @if ($notifications->whereNull('read_at')->count() > 0)
                <form method="POST" action="{{ route('account.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="account-notification-mark-all"><i class="fas fa-check-double" aria-hidden="true"></i> Mark all as read</button>
                </form>
            @endif
        </header>

        <div class="account-notification-list">
            @forelse ($notifications as $notification)
                <article class="account-notification-item {{ $notification->read_at ? '' : 'is-unread' }}">
                    <span class="account-notification-icon" aria-hidden="true">
                        @if (($notification->data['kind'] ?? null) === 'campaign')
                            <i class="fas fa-bullhorn"></i>
                        @elseif (isset($notification->data['order_uuid']))
                            <i class="fas fa-receipt"></i>
                        @elseif (isset($notification->data['reservation_id']))
                            <i class="fas fa-calendar-check"></i>
                        @else
                            <i class="fas fa-bell"></i>
                        @endif
                    </span>
                    <div class="account-notification-copy">
                        <h2>{{ $notification->data['title'] ?? 'Account update' }}</h2>
                        <p>{{ $notification->data['message'] ?? '' }}</p>
                        <time datetime="{{ $notification->created_at->toAtomString() }}">{{ $notification->created_at->format('M j, Y · g:i A') }}</time>
                    </div>
                    @if (! $notification->read_at)
                        <span class="account-notification-new">New</span>
                    @endif
                    @if (! empty($notification->data['url']))
                        <form method="POST" action="{{ route('account.notifications.read', $notification) }}">
                            @csrf
                            <button type="submit" class="account-notification-action"><i class="fas fa-arrow-right" aria-hidden="true"></i> Open update</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('account.notifications.read', $notification) }}">
                            @csrf
                            <button type="submit" class="account-notification-action"><i class="fas fa-check" aria-hidden="true"></i> Mark as read</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="account-notification-empty">
                    <i class="far fa-bell-slash" aria-hidden="true"></i>
                    <p>You’re all caught up. New account and order updates will appear here.</p>
                </div>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
</section>
@endsection
