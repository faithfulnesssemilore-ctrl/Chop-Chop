<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmailVerificationController extends Controller
{
    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
        ]);

        $user = $request->user();
        $key = 'email-verification-otp:'.$user->id;
        $otp = Cache::get($key);

        if (! is_array($otp)
            || ! isset($otp['hash'], $otp['expires_at'])
            || (int) $otp['expires_at'] < now()->timestamp
            || ! Hash::check($validated['code'], $otp['hash'])) {
            throw ValidationException::withMessages([
                'code' => 'The verification code is invalid or has expired.',
            ]);
        }

        Cache::forget($key);
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->intended('/')->with('status', 'Email verified successfully.');
    }
}
