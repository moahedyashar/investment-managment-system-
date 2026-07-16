<?php

declare(strict_types=1);

use App\Support\Authorization\RoleName;

it('renders the management screens for an admin without error', function () {
    $admin = userWithRole(RoleName::Admin);

    $this->actingAs($admin);
    $this->get('/admin/users')->assertSuccessful();
    $this->get('/admin/roles')->assertSuccessful();
    $this->get('/admin/audit-log')->assertSuccessful();
});

it('lets the auditor view users but not create them', function () {
    $auditor = userWithRole(RoleName::Auditor);

    $this->actingAs($auditor);
    $this->get('/admin/users')->assertSuccessful();
    $this->get('/admin/users/create')->assertForbidden();
});

it('forbids a relationship manager from the user admin screen', function () {
    $rm = userWithRole(RoleName::RelationshipManager);

    // RM has no user.* permission at all.
    $this->actingAs($rm)->get('/admin/users')->assertForbidden();
});
