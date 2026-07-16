<?php

declare(strict_types=1);

use App\Filament\Resources\ClientResource\Pages\ListClients;
use App\Models\Client;
use App\Support\Authorization\RoleName;
use Livewire\Livewire;

it('renders client and stakeholder screens for an admin', function () {
    $admin = userWithRole(RoleName::Admin);
    Client::factory()->count(3)->create();

    $this->actingAs($admin);
    $this->get('/admin/clients')->assertSuccessful();
    $this->get('/admin/stakeholders')->assertSuccessful();
});

it('lets an auditor view clients but not create them', function () {
    $auditor = userWithRole(RoleName::Auditor);

    $this->actingAs($auditor);
    $this->get('/admin/clients')->assertSuccessful();
    $this->get('/admin/clients/create')->assertForbidden();
});

it('forbids a client-role user from the back-office clients screen', function () {
    $client = userWithRole(RoleName::Client);

    $this->actingAs($client)->get('/admin/clients')->assertForbidden();
});

it('scopes the clients table to a relationship manager', function () {
    $rm = userWithRole(RoleName::RelationshipManager);
    $mine = Client::factory()->count(2)->create(['relationship_manager_id' => $rm->id]);
    $foreign = Client::factory()->count(3)->create();

    $this->actingAs($rm);

    Livewire::test(ListClients::class)
        ->assertCanSeeTableRecords($mine)
        ->assertCanNotSeeTableRecords($foreign);
});
