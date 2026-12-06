@extends('layouts.admin-guest')

@section('title', 'Staff sign in')

@section('content')
<section class="admin-auth-card" aria-labelledby="admin-login-title">
    <p class="admin-auth-eyebrow">Staff access</p>
    <h1 id="admin-login-title">Staff sign in</h1>
    <p class="admin-auth-description">Authorized administrators only. Multi-factor authentication is required for privileged access.</p>

    @if ($errors->any())
        <div class="admin-auth-error" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label class="admin-auth-label" for="email">Work email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="admin-auth-input" autocomplete="username" required autofocus>

        <label class="admin-auth-label" for="password">Password</label>
        <input id="password" type="password" name="password" class="admin-auth-input" autocomplete="current-password" required>

        <label class="admin-auth-remember" for="remember">
            <input id="remember" type="checkbox" name="remember">
            <span>Remember me</span>
        </label>

        <button type="submit" class="admin-auth-submit">Sign in to admin</button>
    </form>

    <div class="admin-auth-links">
        <a href="{{ route('password.request') }}">Forgot your password?</a>
        <a href="{{ route('login') }}">Customer sign in</a>
    </div>
</section>
@endsection