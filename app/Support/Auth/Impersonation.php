<?php

declare(strict_types=1);

namespace App\Support\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Minimal, session-based impersonation. The original (impersonator) user id is
 * stashed in the session; stopping restores it. Every start/stop is audited.
 */
final class Impersonation
{
    private const SESSION_KEY = 'impersonator_id';

    public function start(User $target): void
    {
        $impersonator = Auth::user();

        if (! $impersonator instanceof User || $impersonator->is($target)) {
            return;
        }

        Session::put(self::SESSION_KEY, $impersonator->getKey());

        activity('impersonation')
            ->performedOn($target)
            ->causedBy($impersonator)
            ->withProperties(['impersonator_id' => $impersonator->getKey(), 'target_id' => $target->getKey()])
            ->event('started')
            ->log("Started impersonating {$target->email}");

        Auth::login($target);
        Session::regenerate();
    }

    public function stop(): void
    {
        $impersonatorId = Session::pull(self::SESSION_KEY);

        if (is_null($impersonatorId)) {
            return;
        }

        $impersonated = Auth::user();
        $impersonator = User::find($impersonatorId);

        if (! $impersonator instanceof User) {
            Auth::logout();

            return;
        }

        activity('impersonation')
            ->performedOn($impersonated)
            ->causedBy($impersonator)
            ->event('stopped')
            ->log('Stopped impersonating');

        Auth::login($impersonator);
        Session::regenerate();
    }

    public function isImpersonating(): bool
    {
        return Session::has(self::SESSION_KEY);
    }
}
