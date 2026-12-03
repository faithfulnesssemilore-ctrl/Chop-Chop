@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h2 class="mb-4">Welcome back</h2>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input id="password" type="password" name="password" class="form-control" required>
                            </div>

                            <div class="mb-3 form-check">
                                <input id="remember" type="checkbox" name="remember" class="form-check-input">
                                <label for="remember" class="form-check-label">Remember me</label>
                            </div>

                            <button type="submit" class="btn btn-dark w-100">Sign in</button>
                        </form>

                        <div class="mt-3 text-center">
                            <a href="{{ route('password.request') }}" class="text-decoration-none">Forgot your password?</a>
                        </div>

                        <hr class="my-4">

                        <a href="{{ route('google.redirect') }}" class="btn btn-outline-dark w-100">Continue with Google</a>

                        <div class="mt-3 text-center">
                            <span>New here?</span>
                            <a href="{{ route('register') }}" class="text-decoration-none">Create an account</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
