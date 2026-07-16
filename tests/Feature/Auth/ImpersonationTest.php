<?php

declare(strict_types=1);

use App\Support\Auth\Impersonation;
use App\Support\Authorization\RoleName;
use Spatie\Activitylog\Models\Activity;

it('lets a super admin start and stop impersonating another user', function () {
    $superAdmin = userWithRole(RoleName::SuperAdmin);
    $target = userWithRole(RoleName::Accountant);

    $this->actingAs($superAdmin);
    $service = app(Impersonation::class);

    $service->start($target);
    expect(auth()->id())->toBe($target->getKey())
        ->and($service->isImpersonating())->toBeTrue();

    $service->stop();
    expect(auth()->id())->toBe($superAdmin->getKey())
        ->and($service->isImpersonating())->toBeFalse();
});

it('audits the start of an impersonation', function () {
    $superAdmin = userWithRole(RoleName::SuperAdmin);
    $target = userWithRole(RoleName::Accountant);

    $this->actingAs($superAdmin);
    app(Impersonation::class)->start($target);

    expect(Activity::query()->where('log_name', 'impersonation')->where('event', 'started')->exists())->toBeTrue();
});

it('denies impersonation to non super admins through the policy', function () {
    $admin = userWithRole(RoleName::Admin);
    $target = userWithRole(RoleName::Client);

    expect($admin->can('impersonate', $target))->toBeFalse();
});

it('never actually impersonates oneself (service no-ops)', function () {
    $superAdmin = userWithRole(RoleName::SuperAdmin);

    $this->actingAs($superAdmin);
    app(Impersonation::class)->start($superAdmin);

    expect(app(Impersonation::class)->isImpersonating())->toBeFalse()
        ->and(auth()->id())->toBe($superAdmin->getKey());
});
