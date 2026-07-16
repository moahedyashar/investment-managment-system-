<?php

declare(strict_types=1);

use App\Models\Client;
use App\Support\Authorization\RoleName;

it('limits a relationship manager to their own clients', function () {
    $rm = userWithRole(RoleName::RelationshipManager);
    $other = userWithRole(RoleName::RelationshipManager);

    Client::factory()->count(2)->create(['relationship_manager_id' => $rm->id]);
    Client::factory()->count(3)->create(['relationship_manager_id' => $other->id]);
    Client::factory()->count(1)->create(); // unassigned

    $this->actingAs($rm);

    expect(Client::count())->toBe(2);
});

it('shows every client to an admin', function () {
    $admin = userWithRole(RoleName::Admin);
    Client::factory()->count(5)->create();

    $this->actingAs($admin);

    expect(Client::count())->toBe(5);
});

it('lets a relationship manager view their client but not another RM\'s', function () {
    $rm = userWithRole(RoleName::RelationshipManager);
    $other = userWithRole(RoleName::RelationshipManager);

    $theirs = Client::factory()->create(['relationship_manager_id' => $rm->id]);
    $foreign = Client::factory()->create(['relationship_manager_id' => $other->id]);

    $this->actingAs($rm);

    expect($rm->can('view', $theirs))->toBeTrue()
        ->and($rm->can('view', $foreign))->toBeFalse()
        ->and($rm->can('update', $foreign))->toBeFalse();
});
