<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Audit\Auditable;
use Spatie\Activitylog\Models\Activity;

it('records an audit entry when an auditable model changes', function () {
    $user = User::factory()->create();

    $user->update(['name' => 'Renamed Person']);

    $activity = Activity::query()->where('log_name', 'user')->latest('id')->first();

    expect($user)->toBeInstanceOf(Auditable::class)
        ->and($activity)->not->toBeNull()
        ->and($activity->event)->toBe('updated')
        ->and($activity->changes()['attributes'] ?? [])->toHaveKey('name');
});

it('excludes secret attributes from the audit diff', function () {
    $user = User::factory()->create();

    $user->update([
        'name' => 'Changed Name',
        'password' => 'a-brand-new-secret',
    ]);

    $activity = Activity::query()->where('log_name', 'user')->latest('id')->first();
    $attributes = $activity->changes()['attributes'] ?? [];

    expect($attributes)->toHaveKey('name')
        ->and($attributes)->not->toHaveKey('password')
        ->and($attributes)->not->toHaveKey('remember_token');
});
