@extends('layouts.app')

@section('title', 'Security Settings | Chop Chop Naija')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="border p-4 p-md-5 rounded">
                    <span class="slbl">Account Security</span>
                    <h1 class="h2 mb-3">Multi-factor Authentication</h1>

                    @if ($errors->has('two_factor'))
                        <div class="alert alert-danger" role="alert">{{ $errors->first('two_factor') }}</div>
                    @endif

                    @if (auth()->user()->two_factor_confirmed_at)
                        <div class="alert alert-success">Two-factor authentication is enabled and confirmed.</div>
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">Disable two-factor authentication</button>
                        </form>
                    @else
                        @if (! auth()->user()->two_factor_secret)
                            <p class="sdesc">Privileged accounts must confirm an authenticator app before accessing admin or superadmin features.</p>
                            <form method="POST" action="{{ route('two-factor.enable') }}">
                                @csrf
                                <button type="submit" class="btn-red">Set up authenticator app</button>
                            </form>
                        @else
                            <p class="sdesc">Scan the QR code with your authenticator app, then enter the six-digit code to confirm setup.</p>
                            <div id="two-factor-qr" class="mb-3"></div>
                            <form method="POST" action="{{ route('two-factor.confirm') }}" class="d-flex flex-wrap gap-2">
                                @csrf
                                <label class="visually-hidden" for="two-factor-code">Authenticator code</label>
                                <input id="two-factor-code" name="code" class="form-control" style="max-width: 180px" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required>
                                <button type="submit" class="btn-red">Confirm setup</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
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
