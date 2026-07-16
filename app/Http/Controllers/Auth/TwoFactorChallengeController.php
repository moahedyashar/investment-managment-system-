<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorChallengeCompleted;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Standalone TOTP challenge presented after a successful password login when
 * the user has confirmed two-factor authentication. Accepts a 6-digit code or
 * a one-time recovery code, then marks the session as 2FA-passed.
 */
class TwoFactorChallengeController extends Controller
{
    public function show(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasEnabledTwoFactor()) {
            return redirect()->to('/admin');
        }

        if ($request->session()->get(EnsureTwoFactorChallengeCompleted::SESSION_KEY, false)) {
            return redirect()->to('/admin');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasEnabledTwoFactor()) {
            return redirect()->to('/admin');
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $throttleKey = 'two-factor:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'code' => __('Too many attempts. Please try again in :seconds seconds.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ]);
        }

        $code = trim($validated['code']);

        if ($user->verifyTwoFactorCode($code) || $user->useRecoveryCode($code)) {
            RateLimiter::clear($throttleKey);
            $request->session()->put(EnsureTwoFactorChallengeCompleted::SESSION_KEY, true);

            return redirect()->intended('/admin');
        }

        RateLimiter::hit($throttleKey, 60);

        throw ValidationException::withMessages([
            'code' => __('The provided two-factor code was invalid.'),
        ]);
    }
}
