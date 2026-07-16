<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Auth\TwoFactor;
use App\Support\Authorization\RoleName;
use PragmaRX\Google2FA\Google2FA;

it('verifies a freshly generated TOTP code and rejects an invalid one', function () {
    $service = app(TwoFactor::class);
    $secret = $service->generateSecret();
    $valid = (new Google2FA)->getCurrentOtp($secret);

    expect($service->verify($secret, $valid))->toBeTrue()
        ->and($service->verify($secret, '000000'))->toBeFalse();
});

it('generates eight uniquely formatted recovery codes', function () {
    $codes = app(TwoFactor::class)->generateRecoveryCodes();

    expect($codes)->toHaveCount(8)
        ->and($codes)->each->toMatch('/^[0-9A-F]{6}-[0-9A-F]{6}$/');
});

it('enables two-factor only after a valid confirmation code', function () {
    $user = User::factory()->create();
    $user->startTwoFactorEnrolment();

    expect($user->hasPendingTwoFactor())->toBeTrue()
        ->and($user->hasEnabledTwoFactor())->toBeFalse()
        ->and($user->confirmTwoFactor('000000'))->toBeFalse();

    $code = (new Google2FA)->getCurrentOtp($user->two_factor_secret);

    expect($user->confirmTwoFactor($code))->toBeTrue()
        ->and($user->fresh()->hasEnabledTwoFactor())->toBeTrue();
});

it('consumes a recovery code exactly once', function () {
    $user = User::factory()->create();
    $user->startTwoFactorEnrolment();
    $code = $user->recoveryCodes()->first();

    expect($user->useRecoveryCode($code))->toBeTrue()
        ->and($user->fresh()->useRecoveryCode($code))->toBeFalse();
});

it('clears the challenge gate after a valid code and reaches the panel', function () {
    $user = userWithRole(RoleName::Admin);
    $user->startTwoFactorEnrolment();
    $user->confirmTwoFactor((new Google2FA)->getCurrentOtp($user->two_factor_secret));

    $code = (new Google2FA)->getCurrentOtp($user->fresh()->two_factor_secret);

    $this->actingAs($user)
        ->post(route('two-factor.challenge.store'), ['code' => $code])
        ->assertRedirect('/admin');
});

it('rejects an invalid challenge code', function () {
    $user = userWithRole(RoleName::Admin);
    $user->startTwoFactorEnrolment();
    $user->confirmTwoFactor((new Google2FA)->getCurrentOtp($user->two_factor_secret));

    $this->actingAs($user)
        ->from(route('two-factor.challenge'))
        ->post(route('two-factor.challenge.store'), ['code' => '000000'])
        ->assertSessionHasErrors('code');
});
