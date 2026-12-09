<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function linkRedirect(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        if ($user->userIdentities()->where('provider', 'google')->exists()) {
            return redirect()->route('account.security')->with('status', 'A Google account is already linked.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function linkCallback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('account.security')->withErrors([
                'google' => 'Google account linking was cancelled or unavailable.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $exception) {
            return redirect()->route('account.security')->withErrors([
                'google' => 'Unable to validate your Google account right now.',
            ]);
        }

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $providerEmail = $googleUser->getEmail();
        $providerSubject = $googleUser->getId();
        $emailVerified = (bool) ($googleUser->user['email_verified'] ?? false);

        if (! $providerEmail || ! $providerSubject || ! $emailVerified || Str::lower(trim($providerEmail)) !== Str::lower($user->email)) {
            return redirect()->route('account.security')->withErrors([
                'google' => 'Use the verified Google account that matches your Chop Chop account email.',
            ]);
        }

        $existingIdentity = UserIdentity::query()
            ->where('provider', 'google')
            ->where('provider_subject', $providerSubject)
            ->first();

        if ($existingIdentity && $existingIdentity->user_id !== $user->id) {
            return redirect()->route('account.security')->withErrors([
                'google' => 'This Google account is already linked to another account.',
            ]);
        }

        $currentIdentity = $user->userIdentities()->where('provider', 'google')->first();

        if ($currentIdentity && $currentIdentity->provider_subject !== $providerSubject) {
            return redirect()->route('account.security')->withErrors([
                'google' => 'A different Google account is already linked.',
            ]);
        }

        $identity = UserIdentity::query()->firstOrCreate(
            [
                'provider' => 'google',
                'provider_subject' => $providerSubject,
            ],
            [
                'user_id' => $user->id,
                'provider_email' => $providerEmail,
                'provider_email_verified' => true,
            ],
        );

        if ($identity->user_id !== $user->id) {
            return redirect()->route('account.security')->withErrors([
                'google' => 'This Google account is already linked to another account.',
            ]);
        }

        $identity->forceFill([
            'provider_email' => $providerEmail,
            'provider_email_verified' => true,
        ])->save();

        return redirect()->route('account.security')->with('status', 'Google account linked successfully.');
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in was cancelled or unavailable.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $exception) {
            return redirect()->route('login')->withErrors([
                'google' => 'Unable to validate your Google account right now.',
            ]);
        }

        $providerEmail = $googleUser->getEmail();
        $providerSubject = $googleUser->getId();
        $emailVerified = (bool) ($googleUser->user['email_verified'] ?? false);

        if (! $providerEmail || ! $emailVerified) {
            return redirect()->route('login')->withErrors([
                'google' => 'A verified Google email is required before continuing.',
            ]);
        }

        $existingIdentity = UserIdentity::query()
            ->where('provider', 'google')
            ->where('provider_subject', $providerSubject)
            ->first();

        if ($existingIdentity) {
            $user = $existingIdentity->user;
        } else {
            $existingUser = User::query()->where('email', $providerEmail)->first();

            if ($existingUser) {
                return redirect()->route('login')->withErrors([
                    'email' => 'This email is already registered. Please sign in with your password and link Google from your account settings.',
                ]);
            }

            $user = User::create([
                'name' => $googleUser->getName() ?: explode('@', $providerEmail)[0],
                'email' => $providerEmail,
                'password' => bcrypt(Str::random(32)),
                'email_verified_at' => now(),
                'status' => User::STATUS_ACTIVE,
            ]);

            $user->assignRole('customer');

            $user->userIdentities()->create([
                'provider' => 'google',
                'provider_subject' => $providerSubject,
                'provider_email' => $providerEmail,
                'provider_email_verified' => true,
            ]);
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            return redirect()->route('login')->withErrors([
                'account' => 'This account is not active.',
            ]);
        }

        if ($request->hasSession()) {
            $request->session()->put('pending_guest_cart_session_id', $request->session()->getId());
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }
}
