@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
<section class="customer-auth-page customer-auth-recovery">
    <div class="container">
        <div class="customer-auth-layout">
            <aside class="auth-story">
                <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="A freshly prepared Chop Chop Naija meal">
                <div class="auth-story-copy">
                    <p class="auth-eyebrow">WE'LL HELP YOU GET BACK</p>
                    <h1>Your next favourite is still here.</h1>
                    <p>Request a secure reset link and get back to ordering.</p>
                    <a href="{{ route('products.index') }}">Explore the menu <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </aside>

            <section class="auth-panel" aria-labelledby="recovery-form-title">
                <div class="auth-panel-inner">
                    <p class="auth-eyebrow">ACCOUNT RECOVERY</p>
                    <h2 id="recovery-form-title">Reset your password</h2>
                    <p class="auth-intro">Enter the email address linked to your account. We’ll send you a reset link.</p>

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

                    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
                        @csrf

                        <div class="auth-field">
                            <label for="email" class="form-label">Email address</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="email" required>
                        </div>

                        <button type="submit" class="store-button store-button-primary auth-submit">Send reset link <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>

                    <p class="auth-switch"><a href="{{ route('login') }}">Back to sign in</a></p>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection
