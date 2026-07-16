<?php

declare(strict_types=1);

use App\Support\Authorization\RoleName;

it('renders the reports centre for an admin', function () {
    $admin = userWithRole(RoleName::Admin);

    $this->actingAs($admin)->get('/admin/reports')->assertSuccessful();
});

it('lets the auditor open the reports centre', function () {
    $auditor = userWithRole(RoleName::Auditor);

    $this->actingAs($auditor)->get('/admin/reports')->assertSuccessful();
});

it('forbids a relationship manager without report.view from a client-role login', function () {
    // A client-role user cannot reach the panel at all.
    $client = userWithRole(RoleName::Client);

    $this->actingAs($client)->get('/admin/reports')->assertForbidden();
});
