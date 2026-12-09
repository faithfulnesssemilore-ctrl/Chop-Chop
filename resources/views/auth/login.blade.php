@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<section class="customer-auth-page customer-auth-login">
    <div class="container">
        <div class="customer-auth-layout">
            <aside class="auth-story">
                <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="A freshly prepared Chop Chop Naija meal">
                <div class="auth-story-copy">
                    <p class="auth-eyebrow">GOOD FOOD, YOUR WAY</p>
                    <h1>Your next favourite is waiting.</h1>
                    <p>Sign in to pick up where you left off and keep your orders close.</p>
                    <a href="{{ route('products.index') }}">Explore the menu <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </aside>

            <section class="auth-panel" aria-labelledby="login-form-title">
                <div class="auth-panel-inner">
                    <p class="auth-eyebrow">YOUR CHOP CHOP ACCOUNT</p>
                    <h2 id="login-form-title">Welcome back</h2>
                    <p class="auth-intro">Sign in to continue to your account.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger auth-errors" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="auth-form">
                        @csrf

                        <div class="auth-field">
                            <label for="email" class="form-label">Email address</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="username" required>
                        </div>

                        <div class="auth-field">
                            <div class="auth-password-heading">
                                <label for="password" class="form-label">Password</label>
                                <a href="{{ route('password.request') }}">Forgot password?</a>
                            </div>
                            <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
                        </div>

                        <div class="auth-form-options">
                            <label class="auth-remember" for="remember">
                                <input id="remember" type="checkbox" name="remember" value="1">
                                <span>Keep me signed in</span>
                            </label>
                        </div>

                        <button type="submit" class="store-button store-button-primary auth-submit">Sign in <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>

                    <div class="auth-divider"><span>or continue with</span></div>

                    <a href="{{ route('google.redirect') }}" class="auth-google-button">
                        <i class="fab fa-google" aria-hidden="true"></i>
                        Continue with Google
                    </a>

                    <p class="auth-switch">New to Chop Chop? <a href="{{ route('register') }}">Create an account</a></p>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection
