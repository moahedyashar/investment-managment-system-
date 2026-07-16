<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Auth\TwoFactor;
use Illuminate\Support\Collection;

/**
 * TOTP two-factor helpers for the User model. Secret and recovery codes are
 * stored encrypted (see the model's casts). A user has "enabled" 2FA only once
 * they have confirmed it with a valid code (two_factor_confirmed_at set).
 */
trait HasTwoFactorAuthentication
{
    public function hasEnabledTwoFactor(): bool
    {
        return ! is_null($this->two_factor_secret) && ! is_null($this->two_factor_confirmed_at);
    }

    public function hasPendingTwoFactor(): bool
    {
        return ! is_null($this->two_factor_secret) && is_null($this->two_factor_confirmed_at);
    }

    /**
     * Begin enrolment: store a fresh (unconfirmed) secret and recovery codes.
     */
    public function startTwoFactorEnrolment(): void
    {
        $service = app(TwoFactor::class);

        $this->forceFill([
            'two_factor_secret' => $service->generateSecret(),
            'two_factor_recovery_codes' => $service->generateRecoveryCodes(),
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function confirmTwoFactor(string $code): bool
    {
        if (is_null($this->two_factor_secret)) {
            return false;
        }

        if (! app(TwoFactor::class)->verify($this->two_factor_secret, $code)) {
            return false;
        }

        $this->forceFill(['two_factor_confirmed_at' => now()])->save();

        return true;
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function verifyTwoFactorCode(string $code): bool
    {
        return ! is_null($this->two_factor_secret)
            && app(TwoFactor::class)->verify($this->two_factor_secret, $code);
    }

    /**
     * Consume a one-time recovery code; returns true if it was valid.
     */
    public function useRecoveryCode(string $code): bool
    {
        $code = trim($code);
        $codes = $this->recoveryCodes();

        if (! $codes->contains($code)) {
            return false;
        }

        $this->forceFill([
            'two_factor_recovery_codes' => $codes->reject(fn (string $c): bool => $c === $code)->values()->all(),
        ])->save();

        return true;
    }

    /**
     * @return Collection<int, string>
     */
    public function recoveryCodes(): Collection
    {
        return collect($this->two_factor_recovery_codes ?? []);
    }

    public function twoFactorQrCodeSvg(): ?string
    {
        if (is_null($this->two_factor_secret)) {
            return null;
        }

        return app(TwoFactor::class)->qrCodeSvg(
            issuer: config('app.name'),
            accountName: (string) $this->email,
            secret: $this->two_factor_secret,
        );
    }
}
