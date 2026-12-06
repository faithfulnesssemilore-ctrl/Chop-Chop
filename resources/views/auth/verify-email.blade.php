@extends('layouts.app')

@section('title', 'Verify email')

@section('content')
<section class="customer-auth-page customer-auth-recovery">
    <div class="container">
        <div class="customer-auth-layout">
            <aside class="auth-story">
                <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="A freshly prepared Chop Chop Naija meal">
                <div class="auth-story-copy">
                    <p class="auth-eyebrow">ONE QUICK CHECK</p>
                    <h1>Confirm your email and you’re ready to go.</h1>
                    <p>We use email verification to help keep your account and orders secure.</p>
                    <a href="{{ route('products.index') }}">Explore the menu <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </aside>

            <section class="auth-panel" aria-labelledby="verification-form-title">
                <div class="auth-panel-inner">
                    <p class="auth-eyebrow">EMAIL VERIFICATION</p>
                    <h2 id="verification-form-title">Check your inbox</h2>
                    <p class="auth-intro" id="verification-help">Enter the 6-digit code we sent to your email. The code expires in 10 minutes.</p>

                    @if (session('status'))
                        <div class="alert alert-success auth-status" role="status" aria-live="polite">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger auth-errors" role="alert">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('email-verification.verify-code') }}" class="auth-form">
                        @csrf
                        <div class="auth-field">
                            <label for="verification-code" class="form-label">6-digit verification code</label>
                            <input id="verification-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" aria-describedby="verification-help" class="form-control text-center" required>
                        </div>
                        <button type="submit" class="store-button store-button-primary auth-submit">Verify email <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>

                    <form method="POST" action="{{ route('verification.send') }}" class="auth-resend-form">
                        @csrf
                        <button type="submit" class="auth-google-button">Resend verification code</button>
                    </form>

                    <p class="auth-switch"><a href="{{ route('home') }}">Return to the storefront</a></p>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection
