<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Post-login 2FA gate for the back-office panel. If the authenticated user has
 * confirmed two-factor authentication but has not yet passed the challenge in
 * this session, panel requests are redirected to the (standalone) challenge
 * route. Logout is always allowed so a user can escape a stuck challenge.
 */
class EnsureTwoFactorChallengeCompleted
{
    public const SESSION_KEY = 'auth.two_factor_passed';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User
            && $user->hasEnabledTwoFactor()
            && ! $request->session()->get(self::SESSION_KEY, false)
            && ! $request->routeIs('filament.admin.auth.logout')
        ) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
