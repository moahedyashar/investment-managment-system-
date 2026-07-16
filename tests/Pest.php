<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
| Feature tests boot the full framework and use a transactional, freshly
| migrated database (RefreshDatabase). Unit tests stay framework-light.
*/

use App\Models\User;
use App\Support\Authorization\RoleName;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Domain helpers
|--------------------------------------------------------------------------
*/

/**
 * Seed the role/permission catalogue and clear the spatie cache. Safe to call
 * repeatedly within a test run.
 */
function seedRolesAndPermissions(): void
{
    test()->seed(RolePermissionSeeder::class);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/**
 * Create a user holding the given role (seeding roles first if needed).
 *
 * @param  array<string, mixed>  $attributes
 */
function userWithRole(RoleName|string $role, array $attributes = []): User
{
    seedRolesAndPermissions();

    $user = User::factory()->create($attributes);
    $user->assignRole($role instanceof RoleName ? $role->value : $role);

    return $user->fresh();
}
