<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use App\Models\User;
use App\Support\Authorization\RoleName;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

/**
 * Resolves the back-office users who should receive a given alert, by
 * permission or role. Only active users are returned. Resilient: if the
 * permission/role hasn't been seeded (e.g. a low-level unit test that doesn't
 * boot RBAC), it returns no recipients rather than throwing.
 *
 * @phpstan-type Users Collection<int, User>
 */
final class Recipients
{
    /**
     * @return Collection<int, User>
     */
    public function withPermission(string $permission): Collection
    {
        try {
            return User::query()->permission($permission)->where('is_active', true)->get();
        } catch (PermissionDoesNotExist) {
            return new Collection;
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function admins(): Collection
    {
        try {
            return User::query()
                ->role([RoleName::SuperAdmin->value, RoleName::Admin->value])
                ->where('is_active', true)
                ->get();
        } catch (RoleDoesNotExist) {
            return new Collection;
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function transactionApprovers(): Collection
    {
        return $this->withPermission('transaction.approve');
    }
}
