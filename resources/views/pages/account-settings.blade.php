@extends('layouts.app')

@section('title', 'Account Settings | Chop Chop Naija')

@section('content')
<section class="account-page">
    <div class="container">
        <div class="account-page-topline">
            <p class="account-eyebrow mb-0">My account / Settings</p>
            <a class="account-text-link" href="{{ route('account.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Account overview</a>
        </div>

        <header class="account-page-heading">
            <div>
                <p class="account-eyebrow">Your details</p>
                <h1>Account settings</h1>
                <p>Update your profile and sign-in details.</p>
            </div>
            <span class="account-heading-mark"><i class="fas fa-sliders" aria-hidden="true"></i></span>
        </header>

        @if (session('status'))
            <div class="account-notice" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i> Your settings have been updated.</div>
        @endif

        <div class="account-settings-layout">
            <nav class="account-settings-nav" aria-label="Account sections">
                <span class="account-settings-nav-label">Account</span>
                <a href="{{ route('account.index') }}"><i class="fas fa-grid-2" aria-hidden="true"></i> Overview</a>
                <a href="{{ route('account.orders.index') }}"><i class="fas fa-receipt" aria-hidden="true"></i> Orders</a>
                <a href="{{ route('account.notifications.index') }}"><i class="fas fa-bell" aria-hidden="true"></i> Notifications</a>
                <a href="{{ route('account.addresses.index') }}"><i class="fas fa-location-dot" aria-hidden="true"></i> Addresses</a>
                <a class="is-active" href="{{ route('account.settings') }}" aria-current="page"><i class="fas fa-sliders" aria-hidden="true"></i> Settings</a>
                <a href="{{ route('account.security') }}"><i class="fas fa-shield-halved" aria-hidden="true"></i> Security &amp; MFA</a>
            </nav>

            <div class="account-settings-content">
                <section class="account-settings-section" aria-labelledby="profile-details-title">
                    <div class="account-settings-section-heading">
                        <span class="account-settings-icon"><i class="fas fa-user" aria-hidden="true"></i></span>
                        <div><h2 id="profile-details-title">Personal information</h2><p>Your name and email used for orders and account updates.</p></div>
                    </div>
                    <form method="POST" action="{{ route('user-profile-information.update') }}" class="account-form">
                        @csrf
                        @method('PUT')
                        <div class="account-form-row">
                            <div class="account-field">
                                <label for="account-name">Full name</label>
                                <input id="account-name" class="form-control" type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="255">
                            </div>
                            <div class="account-field">
                                <label for="account-email">Email address</label>
                                <input id="account-email" class="form-control" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required maxlength="255">
                            </div>
                        </div>
                        <p class="account-field-note"><i class="fas fa-circle-info" aria-hidden="true"></i> Changing your email requires verifying the new address.</p>
                        <button class="account-button account-button-primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i> Save profile</button>
                    </form>
                </section>

                <section class="account-settings-section" aria-labelledby="password-title">
                    <div class="account-settings-section-heading">
                        <span class="account-settings-icon is-red"><i class="fas fa-key" aria-hidden="true"></i></span>
                        <div><h2 id="password-title">Change password</h2><p>Confirm your current password before choosing a new one.</p></div>
                    </div>
                    <form method="POST" action="{{ route('user-password.update') }}" class="account-form">
                        @csrf
                        @method('PUT')
                        <div class="account-field">
                            <label for="current-password">Current password</label>
                            <input id="current-password" class="form-control" type="password" name="current_password" autocomplete="current-password" required>
                        </div>
                        <div class="account-form-row">
                            <div class="account-field">
                                <label for="new-password">New password</label>
                                <input id="new-password" class="form-control" type="password" name="password" autocomplete="new-password" required>
                            </div>
                            <div class="account-field">
                                <label for="confirm-password">Confirm new password</label>
                                <input id="confirm-password" class="form-control" type="password" name="password_confirmation" autocomplete="new-password" required>
                            </div>
                        </div>
                        <button class="account-button account-button-secondary" type="submit"><i class="fas fa-lock" aria-hidden="true"></i> Update password</button>
                    </form>
                </section>

                <section class="account-settings-section account-security-settings" aria-labelledby="security-settings-title">
                    <div class="account-settings-section-heading">
                        <span class="account-settings-icon is-green"><i class="fas fa-shield-halved" aria-hidden="true"></i></span>
                        <div><h2 id="security-settings-title">Security and connected accounts</h2><p>Manage MFA and your linked Google identity.</p></div>
                    </div>
                    <div class="account-settings-security-row">
                        <div>
                            <strong>Authenticator app</strong>
                            <span>{{ $user->hasEnabledTwoFactorAuthentication() ? 'Multi-factor authentication is enabled.' : 'Multi-factor authentication is not enabled.' }}</span>
                        </div>
                        <a class="account-button account-button-secondary" href="{{ route('account.security') }}">Security settings <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </section>

                <div class="account-signout-row">
                    <div><strong>Finished here?</strong><span>Sign out of your account on this device.</span></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="account-button account-button-danger" type="submit"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection