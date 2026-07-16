<?php

declare(strict_types=1);

use App\Domain\Parties\AssignRelationshipManager;
use App\Domain\Parties\ChangePartyStatus;
use App\Enums\PartyStatus;
use App\Models\Client;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

it('generates a unique, prefixed reference automatically', function () {
    $a = Client::factory()->create();
    $b = Client::factory()->create();

    expect($a->reference)->toStartWith('CLI-')
        ->and($b->reference)->toStartWith('CLI-')
        ->and($a->reference)->not->toBe($b->reference);
});

it('excludes the national id from the audit diff', function () {
    $client = Client::factory()->create(['national_id' => 'SECRET12345']);

    $client->update(['full_name' => 'Renamed Person', 'national_id' => 'NEWSECRET999']);

    $activity = Activity::query()->where('log_name', 'client')->latest('id')->first();
    $attributes = $activity->changes()['attributes'] ?? [];

    expect($attributes)->toHaveKey('full_name')
        ->and($attributes)->not->toHaveKey('national_id');
});

it('masks the national id to the last four characters', function () {
    $client = Client::factory()->create(['national_id' => 'AB12345678']);

    expect($client->maskedNationalId())
        ->toEndWith('5678')
        ->toContain('•');
});

it('stamps onboarded_at the first time a client is activated', function () {
    $client = Client::factory()->pending()->create(['onboarded_at' => null]);

    expect($client->onboarded_at)->toBeNull();

    $updated = ChangePartyStatus::run($client, PartyStatus::Active);

    expect($updated->status)->toBe(PartyStatus::Active)
        ->and($updated->onboarded_at)->not->toBeNull();
});

it('assigns a relationship manager through the action', function () {
    $client = Client::factory()->create(['relationship_manager_id' => null]);
    $rm = User::factory()->create();

    AssignRelationshipManager::run($client, $rm->id);

    expect($client->fresh()->relationship_manager_id)->toBe($rm->id);
});
