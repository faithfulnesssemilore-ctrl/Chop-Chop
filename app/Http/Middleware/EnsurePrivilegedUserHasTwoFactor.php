<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePrivilegedUserHasTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasAnyRole(['admin', 'super_admin']) && ! $user->hasEnabledTwoFactorAuthentication()) {
            return to_route('account.security')->withErrors([
                'two_factor' => 'Multi-factor authentication must be enabled before accessing privileged features.',
            ]);
        }

        return $next($request);
    }
}
