@extends('layouts.app')

@section('title', 'Security Settings | Chop Chop Naija')

@section('content')
<section class="account-page">
    <div class="container">
        <div class="account-page-topline">
            <p class="account-eyebrow mb-0">My account / Security</p>
            <a class="account-text-link" href="{{ route('account.settings') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Account settings</a>
        </div>
        <header class="account-page-heading">
            <div>
                <p class="account-eyebrow">Sign-in protection</p>
                <h1>Security &amp; MFA</h1>
                <p>Protect your account and manage connected sign-in methods.</p>
            </div>
            <span class="account-heading-mark"><i class="fas fa-shield-halved" aria-hidden="true"></i></span>
        </header>

        <div class="account-security-settings-content">
            <section class="account-settings-section" aria-labelledby="mfa-title">
                <div class="account-settings-section-heading">
                    <span class="account-settings-icon is-green"><i class="fas fa-mobile-screen-button" aria-hidden="true"></i></span>
                    <div><h2 id="mfa-title">Multi-factor authentication</h2><p>Use an authenticator app as a second check when signing in.</p></div>
                </div>

                    @if ($errors->has('google'))
                        <div class="alert alert-danger" role="alert">{{ $errors->first('google') }}</div>
                    @endif

                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($errors->has('two_factor'))
                        <div class="alert alert-danger" role="alert">{{ $errors->first('two_factor') }}</div>
                    @endif

                    @if (auth()->user()->hasEnabledTwoFactorAuthentication())
                        <div class="account-security-state is-secure" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i><span><strong>Authenticator enabled</strong><small>Multi-factor authentication is active on this account.</small></span></div>
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="account-button account-button-danger">Disable authenticator</button>
                        </form>
                    @else
                        @if (! auth()->user()->two_factor_secret)
                            <div class="account-security-state is-attention"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span><strong>Authenticator not enabled</strong><small>Set it up now to add a second sign-in check.</small></span></div>
                            <form method="POST" action="{{ route('two-factor.enable') }}">
                                @csrf
                                <button type="submit" class="account-button account-button-primary"><i class="fas fa-mobile-screen-button" aria-hidden="true"></i> Set up authenticator</button>
                            </form>
                        @else
                            <div class="account-security-state is-attention"><i class="fas fa-hourglass-half" aria-hidden="true"></i><span><strong>Finish authenticator setup</strong><small>Scan the QR code, then confirm with the six-digit code from your app.</small></span></div>
                            <div id="two-factor-qr" class="account-qr-code mb-3"></div>
                            <form method="POST" action="{{ route('two-factor.confirm') }}" class="account-mfa-confirm-form">
                                @csrf
                                <label class="visually-hidden" for="two-factor-code">Authenticator code</label>
                                <input id="two-factor-code" name="code" class="form-control" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required>
                                <button type="submit" class="account-button account-button-primary">Confirm setup</button>
                            </form>
                        @endif
                    @endif
            </section>

            <section class="account-settings-section" aria-labelledby="connected-accounts-title">
                <div class="account-settings-section-heading">
                    <span class="account-settings-icon"><i class="fab fa-google" aria-hidden="true"></i></span>
                    <div><h2 id="connected-accounts-title">Connected accounts</h2><p>Manage external sign-in linked to your account.</p></div>
                </div>

                @if ($googleIdentity)
                    <div class="account-settings-security-row">
                        <div><strong>Google</strong><span>Linked as {{ $googleIdentity->provider_email }}</span></div>
                        <span class="account-security-status is-secure"><i class="fas fa-circle-check" aria-hidden="true"></i> Connected</span>
                    </div>
                @else
                    <div class="account-settings-security-row">
                        <div><strong>Google</strong><span>Link a verified Google account using this account's email address.</span></div>
                        <a href="{{ route('account.security.google.redirect') }}" class="account-button account-button-secondary"><i class="fab fa-google" aria-hidden="true"></i> Link Google account</a>
                    </div>
                @endif
            </section>
        </div>
    </div>
</section>

@if (auth()->user()->two_factor_secret && ! auth()->user()->two_factor_confirmed_at)
<script>
fetch('{{ route('two-factor.qr-code') }}', { headers: { Accept: 'application/json' } })
    .then(function (response) { return response.json(); })
    .then(function (data) {
        if (data.svg) {
            document.getElementById('two-factor-qr').innerHTML = data.svg;
        }
    });
</script>
@endif
@endsection
