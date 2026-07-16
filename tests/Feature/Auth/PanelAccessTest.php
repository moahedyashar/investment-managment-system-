<?php

declare(strict_types=1);

use App\Support\Authorization\RoleName;

it('admits an active back-office user to the panel', function () {
    $admin = userWithRole(RoleName::Admin);

    $this->actingAs($admin)->get('/admin')->assertSuccessful();
});

it('forbids a client from the back-office panel', function () {
    $client = userWithRole(RoleName::Client);

    $this->actingAs($client)->get('/admin')->assertForbidden();
});

it('forbids a suspended back-office user', function () {
    $admin = userWithRole(RoleName::Admin, ['is_active' => false]);

    $this->actingAs($admin)->get('/admin')->assertForbidden();
});

it('redirects a 2FA-enabled user to the challenge before the panel', function () {
    $admin = userWithRole(RoleName::Admin);
    $admin->forceFill([
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
        'two_factor_recovery_codes' => ['AAA-BBB'],
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('two-factor.challenge'));
});
