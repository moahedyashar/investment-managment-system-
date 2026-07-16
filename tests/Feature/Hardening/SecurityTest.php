<?php

declare(strict_types=1);

use App\Models\Document;
use App\Support\Authorization\RoleName;

it('redirects an unauthenticated visitor away from the back-office panel', function () {
    $this->get('/admin')->assertRedirect();
});

it('serves the portal sign-in page to guests', function () {
    $this->get('/portal/login')->assertOk();
});

it('refuses an unsigned document download even for an admin', function () {
    $admin = userWithRole(RoleName::Admin);
    $document = Document::factory()->create();

    // No signature → the signed middleware rejects it.
    $this->actingAs($admin)
        ->get(route('documents.download', $document))
        ->assertForbidden();
});

it('blocks a relationship manager from the settings page', function () {
    $rm = userWithRole(RoleName::RelationshipManager);

    // RM has no setting.* permission.
    expect($rm->can('setting.view'))->toBeFalse();
});
