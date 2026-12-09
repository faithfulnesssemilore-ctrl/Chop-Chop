@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<section class="customer-auth-page customer-auth-register">
    <div class="container">
        <div class="customer-auth-layout">
            <aside class="auth-story">
                <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="A freshly prepared Chop Chop Naija meal">
                <div class="auth-story-copy">
                    <p class="auth-eyebrow">GOOD FOOD, YOUR WAY</p>
                    <h1>Make room for something delicious.</h1>
                    <p>Create your customer account and make your next order a little easier.</p>
                    <a href="{{ route('products.index') }}">Explore the menu <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </aside>

            <section class="auth-panel" aria-labelledby="register-form-title">
                <div class="auth-panel-inner">
                    <p class="auth-eyebrow">JOIN CHOP CHOP NAIJA</p>
                    <h2 id="register-form-title">Create your account</h2>
                    <p class="auth-intro">A few details, then you’re ready to order.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger auth-errors" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register') }}" class="auth-form">
                        @csrf

                        <div class="auth-field">
                            <label for="name" class="form-label">Full name</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control" autocomplete="name" required>
                        </div>

                        <div class="auth-field">
                            <label for="email" class="form-label">Email address</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="email" required>
                        </div>

                        <div class="auth-field">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" type="password" name="password" class="form-control" autocomplete="new-password" required>
                        </div>

                        <div class="auth-field">
                            <label for="password_confirmation" class="form-label">Confirm password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="store-button store-button-primary auth-submit">Create account <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>

                    <div class="auth-divider"><span>or continue with</span></div>

                    <a href="{{ route('google.redirect') }}" class="auth-google-button">
                        <i class="fab fa-google" aria-hidden="true"></i>
                        Sign up with Google
                    </a>

                    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection
