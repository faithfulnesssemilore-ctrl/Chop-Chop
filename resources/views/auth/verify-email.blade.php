@extends('layouts.app')

@section('title', 'Verify email')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h2 class="mb-3">Verify your email</h2>

                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif

                        <p>Enter the 6-digit verification code sent to your email address. The code expires in 10 minutes.</p>

                        <form method="POST" action="{{ route('email-verification.verify-code') }}" class="mb-3">
                            @csrf
                            <label for="verification-code" class="form-label">Verification code</label>
                            <input id="verification-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" class="form-control text-center" required>
                            @error('code')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-dark w-100 mt-3">Verify email</button>
                        </form>

                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-dark w-100">Resend verification code</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
