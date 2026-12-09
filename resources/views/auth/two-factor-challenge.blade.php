@php($isAdminLogin = session('auth.login_context') === 'admin')

@extends($isAdminLogin ? 'layouts.admin-guest' : 'layouts.app')

@section('title', $isAdminLogin ? 'Staff verification' : 'Two-factor verification')

@section('content')
@if ($isAdminLogin)
    <section class="admin-auth-card" aria-labelledby="two-factor-title">
@else
    <section class="customer-auth-page customer-auth-login">
        <div class="container">
            <div class="customer-auth-layout">
                <aside class="auth-story">
                    <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="A freshly prepared Chop Chop Naija meal">
                    <div class="auth-story-copy">
                        <p class="auth-eyebrow">GOOD FOOD, YOUR WAY</p>
                        <h1>One more step to your account.</h1>
                        <p>Verify it is really you to continue securely.</p>
                    </div>
                </aside>
                <section class="auth-panel" aria-labelledby="two-factor-title">
                    <div class="auth-panel-inner">
@endif
                        <p class="{{ $isAdminLogin ? 'admin-auth-eyebrow' : 'auth-eyebrow' }}">
                            {{ $isAdminLogin ? 'SECURE STAFF ACCESS' : 'SECURE SIGN IN' }}
                        </p>
                        <h1 id="two-factor-title">{{ $isAdminLogin ? 'Staff verification' : 'Two-factor verification' }}</h1>
                        <p class="{{ $isAdminLogin ? 'admin-auth-description' : 'auth-intro' }}">
                            Enter the code from your authenticator app, or use one of your recovery codes.
                        </p>

                        @if ($errors->any())
                            <div class="{{ $isAdminLogin ? 'admin-auth-error' : 'alert alert-danger auth-errors' }}" role="alert">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('two-factor.login.store') }}" class="{{ $isAdminLogin ? '' : 'auth-form' }}">
                            @csrf
                            <div class="{{ $isAdminLogin ? '' : 'auth-field' }}">
                                <label for="code" class="{{ $isAdminLogin ? 'admin-auth-label' : 'form-label' }}">Authenticator code</label>
                                <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" class="{{ $isAdminLogin ? 'admin-auth-input' : 'form-control' }}" required autofocus>
                            </div>
                            <button type="submit" class="{{ $isAdminLogin ? 'admin-auth-submit' : 'store-button store-button-primary auth-submit' }}">Verify and continue</button>
                        </form>

                        <p class="{{ $isAdminLogin ? 'admin-auth-description' : 'auth-intro' }}">Or use a recovery code:</p>

                        <form method="POST" action="{{ route('two-factor.login.store') }}" class="{{ $isAdminLogin ? '' : 'auth-form' }}">
                            @csrf
                            <div class="{{ $isAdminLogin ? '' : 'auth-field' }}">
                                <label for="recovery_code" class="{{ $isAdminLogin ? 'admin-auth-label' : 'form-label' }}">Recovery code</label>
                                <input id="recovery_code" type="text" name="recovery_code" autocomplete="off" class="{{ $isAdminLogin ? 'admin-auth-input' : 'form-control' }}" required>
                            </div>
                            <button type="submit" class="{{ $isAdminLogin ? 'admin-auth-submit' : 'store-button store-button-primary auth-submit' }}">Use recovery code</button>
                        </form>
@if ($isAdminLogin)
    </section>
@else
                    </div>
                </section>
            </div>
        </div>
    </section>
@endif
@endsection