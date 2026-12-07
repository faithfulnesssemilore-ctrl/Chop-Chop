@extends('layouts.app')

@section('title', 'My Account | Chop Chop Naija')

@section('content')
<section class="account-page">
    <div class="container">
        <div class="account-page-topline">
            <p class="account-eyebrow mb-0">Your account</p>
            <a class="account-text-link" href="{{ route('products.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to the menu</a>
        </div>

        <header class="account-overview-header">
            <div class="account-welcome-copy">
                <a class="account-brand-lockup" href="{{ route('home') }}" aria-label="Chop Chop Naija home">
                    <span class="site-brand-mark"><i class="fas fa-utensils" aria-hidden="true"></i></span>
                    <span class="site-brand-copy"><strong>Chop Chop <em>Naija</em></strong><small>Good food, your way</small></span>
                </a>
                <p class="account-eyebrow">My account</p>
                <h1>Welcome back, {{ $user->name }}</h1>
                <p class="account-welcome-note">Your orders, saved details, and account settings in one place.</p>
            </div>
            <div class="account-identity-panel">
                <span class="account-avatar" aria-hidden="true"><i class="fas fa-user"></i></span>
                <div class="account-identity-copy">
                    <strong>{{ $user->name }}</strong>
                    <span>{{ $user->email }}</span>
                    <span class="account-status-chip {{ $user->hasVerifiedEmail() ? 'is-verified' : 'is-pending' }}">
                        <i class="fas {{ $user->hasVerifiedEmail() ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true"></i>
                        {{ $user->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }}
                    </span>
                </div>
                <a class="account-identity-edit" href="{{ route('account.settings') }}" aria-label="Edit account settings" title="Edit account settings"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
            </div>
        </header>

        <div class="account-stat-grid" aria-label="Account summary">
            <a class="account-stat" href="{{ route('account.orders.index') }}">
                <span class="account-stat-label">Orders</span>
                <strong>{{ $orderCount }}</strong>
                <span class="account-stat-foot">View your purchases <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
            </a>
            <a class="account-stat" href="{{ route('account.addresses.index') }}">
                <span class="account-stat-label">Saved addresses</span>
                <strong>{{ $addressCount }}</strong>
                <span class="account-stat-foot">Manage delivery details <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
            </a>
            <a class="account-stat" href="{{ route('account.wishlist.index') }}">
                <span class="account-stat-label">Wishlist</span>
                <strong>{{ $wishlistCount }}</strong>
                <span class="account-stat-foot">Your saved favourites <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
            </a>
        </div>

        <div class="account-content-grid">
            <section class="account-content-main" aria-labelledby="account-activity-title">
                <div class="account-section-heading">
                    <div>
                        <p class="account-eyebrow">Activity</p>
                        <h2 id="account-activity-title">Recent order</h2>
                    </div>
                    <a class="account-text-link" href="{{ route('account.orders.index') }}">All orders <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>

                @if ($latestOrder)
                    <article class="account-recent-order">
                        <span class="account-order-icon"><i class="fas fa-bag-shopping" aria-hidden="true"></i></span>
                        <div class="account-recent-order-info">
                            <strong>Order #{{ $latestOrder->id }}</strong>
                            <span>{{ $latestOrder->created_at->format('M j, Y') }} <span aria-hidden="true">·</span> {{ str($latestOrder->status)->replace('_', ' ')->title() }}</span>
                        </div>
                        <strong class="account-order-total">₦{{ number_format($latestOrder->total_cents / 100, 2) }}</strong>
                        <a class="account-order-view" href="{{ route('orders.show', $latestOrder) }}" aria-label="View order {{ $latestOrder->id }}"><i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    </article>
                @else
                    <div class="account-empty-state">
                        <span class="account-empty-icon"><i class="fas fa-utensils" aria-hidden="true"></i></span>
                        <div><strong>Your next favourite is waiting.</strong><p class="mb-0">Your order history will show up here after your first purchase.</p></div>
                        <a class="account-button account-button-primary" href="{{ route('products.index') }}">Explore the menu</a>
                    </div>
                @endif

                <div class="account-section-heading account-shortcuts-heading">
                    <div>
                        <p class="account-eyebrow">Quick access</p>
                        <h2>Manage your account</h2>
                    </div>
                </div>
                <div class="account-shortcut-grid">
                    <a class="account-shortcut" href="{{ route('account.addresses.index') }}">
                        <span class="account-shortcut-icon is-green"><i class="fas fa-location-dot" aria-hidden="true"></i></span>
                        <span><strong>Delivery addresses</strong><small>Update where we bring your order</small></span>
                        <i class="fas fa-arrow-right account-shortcut-arrow" aria-hidden="true"></i>
                    </a>
                    <a class="account-shortcut" href="{{ route('account.wishlist.index') }}">
                        <span class="account-shortcut-icon is-red"><i class="fas fa-heart" aria-hidden="true"></i></span>
                        <span><strong>Saved favourites</strong><small>Find dishes you have bookmarked</small></span>
                        <i class="fas fa-arrow-right account-shortcut-arrow" aria-hidden="true"></i>
                    </a>
                    <a class="account-shortcut" href="{{ route('account.settings') }}">
                        <span class="account-shortcut-icon is-gold"><i class="fas fa-sliders" aria-hidden="true"></i></span>
                        <span><strong>Account settings</strong><small>Profile details and password</small></span>
                        <i class="fas fa-arrow-right account-shortcut-arrow" aria-hidden="true"></i>
                    </a>
                    <a class="account-shortcut" href="{{ route('account.security') }}">
                        <span class="account-shortcut-icon is-ink"><i class="fas fa-shield-halved" aria-hidden="true"></i></span>
                        <span><strong>Security &amp; MFA</strong><small>Authenticator and connected accounts</small></span>
                        <i class="fas fa-arrow-right account-shortcut-arrow" aria-hidden="true"></i>
                    </a>
                </div>
            </section>

            <aside class="account-security-panel" aria-labelledby="account-security-title">
                <div class="account-panel-icon"><i class="fas fa-shield-halved" aria-hidden="true"></i></div>
                <p class="account-eyebrow">Account protection</p>
                <h2 id="account-security-title">Multi-factor authentication</h2>
                @if ($user->hasEnabledTwoFactorAuthentication())
                    <p>Your account has an extra layer of sign-in protection enabled.</p>
                    <span class="account-security-status is-secure"><i class="fas fa-circle-check" aria-hidden="true"></i> Protected</span>
                @else
                    <p>Use an authenticator app to add another layer of protection to your account.</p>
                    <span class="account-security-status is-attention"><i class="fas fa-circle-exclamation" aria-hidden="true"></i> Not enabled</span>
                @endif
                <a class="account-button account-button-secondary" href="{{ route('account.security') }}">Manage security <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </aside>
        </div>
    </div>
</section>
@endsection