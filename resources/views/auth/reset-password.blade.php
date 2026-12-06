@extends('layouts.app')

@section('title', 'Choose a new password')

@section('content')
<section class="customer-auth-page customer-auth-recovery">
    <div class="container">
        <div class="customer-auth-layout">
            <aside class="auth-story">
                <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="A freshly prepared Chop Chop Naija meal">
                <div class="auth-story-copy">
                    <p class="auth-eyebrow">ALMOST BACK AT THE TABLE</p>
                    <h1>Set a new password. Pick up where you left off.</h1>
                    <p>Choose a strong password to secure your Chop Chop account.</p>
                    <a href="{{ route('products.index') }}">Explore the menu <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </aside>

            <section class="auth-panel" aria-labelledby="reset-form-title">
                <div class="auth-panel-inner">
                    <p class="auth-eyebrow">ACCOUNT RECOVERY</p>
                    <h2 id="reset-form-title">Choose a new password</h2>
                    <p class="auth-intro">Use the email address that received your reset link.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger auth-errors" role="alert">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
                        @csrf
                        <input type="hidden" name="token" value="{{ $request->route('token') }}">

                        <div class="auth-field">
                            <label for="email" class="form-label">Email address</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" class="form-control" autocomplete="email" required>
                        </div>

                        <div class="auth-field">
                            <label for="password" class="form-label">New password</label>
                            <input id="password" type="password" name="password" class="form-control" autocomplete="new-password" required>
                        </div>

                        <div class="auth-field">
                            <label for="password_confirmation" class="form-label">Confirm new password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="store-button store-button-primary auth-submit">Update password <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>

                    <p class="auth-switch"><a href="{{ route('login') }}">Back to sign in</a></p>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection
