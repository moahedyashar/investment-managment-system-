<?php

declare(strict_types=1);

use App\Models\Document;
use App\Support\Authorization\RoleName;

it('renders the documents and onboarding queues for an admin', function () {
    $admin = userWithRole(RoleName::Admin);

    $this->actingAs($admin);
    $this->get('/admin/documents')->assertSuccessful();
    $this->get('/admin/compliance-cases')->assertSuccessful();
});

it('allows an admin to verify documents but not an auditor', function () {
    $admin = userWithRole(RoleName::Admin);
    $auditor = userWithRole(RoleName::Auditor);
    $document = Document::factory()->create();

    expect($admin->can('verify', $document))->toBeTrue()
        ->and($auditor->can('verify', $document))->toBeFalse();
});

it('lets an auditor view the documents queue read-only', function () {
    $auditor = userWithRole(RoleName::Auditor);

    $this->actingAs($auditor)->get('/admin/documents')->assertSuccessful();
});
