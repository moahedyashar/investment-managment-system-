<?php

declare(strict_types=1);

use App\Support\Authorization\PermissionRegistry;
use App\Support\Authorization\RoleName;

it('grants the super admin every ability via the Gate::before hook', function () {
    $user = userWithRole(RoleName::SuperAdmin);

    expect($user->can('user.delete'))->toBeTrue()
        ->and($user->can('transaction.approve'))->toBeTrue()
        // Even an ability with no permission row passes for the super admin.
        ->and($user->can('something.not.registered'))->toBeTrue()
        ->and($user->isSuperAdmin())->toBeTrue();
});

it('limits the auditor to read-only (view/export) abilities', function () {
    $user = userWithRole(RoleName::Auditor);

    expect($user->can('client.view'))->toBeTrue()
        ->and($user->can('report.export'))->toBeTrue()
        ->and($user->can('audit_log.view'))->toBeTrue()
        ->and($user->can('client.create'))->toBeFalse()
        ->and($user->can('client.edit'))->toBeFalse()
        ->and($user->can('client.delete'))->toBeFalse()
        ->and($user->can('transaction.approve'))->toBeFalse();
});

it('makes the accountant a transaction maker, not a checker', function () {
    $user = userWithRole(RoleName::Accountant);

    expect($user->can('transaction.create'))->toBeTrue()
        ->and($user->can('transaction.export'))->toBeTrue()
        ->and($user->can('transaction.approve'))->toBeFalse();
});

it('makes the portfolio manager a transaction checker', function () {
    $user = userWithRole(RoleName::PortfolioManager);

    expect($user->can('transaction.approve'))->toBeTrue()
        ->and($user->can('investment.approve'))->toBeTrue()
        ->and($user->can('user.create'))->toBeFalse();
});

it('lets the relationship manager manage clients but not approve money', function () {
    $user = userWithRole(RoleName::RelationshipManager);

    expect($user->can('client.create'))->toBeTrue()
        ->and($user->can('client.edit'))->toBeTrue()
        ->and($user->can('transaction.create'))->toBeTrue()
        ->and($user->can('transaction.approve'))->toBeFalse()
        ->and($user->can('user.create'))->toBeFalse();
});

it('restricts the client to portal access only', function () {
    $user = userWithRole(RoleName::Client);

    expect($user->can(PermissionRegistry::PORTAL_ACCESS))->toBeTrue()
        ->and($user->can('client.view'))->toBeFalse()
        ->and($user->isBackOfficeUser())->toBeFalse()
        ->and($user->isClient())->toBeTrue();
});

it('gives the admin broad access but never impersonation', function () {
    $user = userWithRole(RoleName::Admin);

    expect($user->can('user.create'))->toBeTrue()
        ->and($user->can('client.delete'))->toBeTrue()
        ->and($user->can(PermissionRegistry::IMPERSONATE))->toBeFalse();
});
