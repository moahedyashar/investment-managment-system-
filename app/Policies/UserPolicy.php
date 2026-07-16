<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\Authorization\PermissionRegistry;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends BasePolicy
{
    protected string $subject = 'user';

    /**
     * Impersonation is a dedicated, Super-Admin-only permission, and a user can
     * never impersonate themselves.
     */
    public function impersonate(User $actor, User $target): bool
    {
        return $actor->isNot($target)
            && $actor->can(PermissionRegistry::IMPERSONATE);
    }

    /**
     * Guard against a user deleting their own account from the panel.
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->isNot($model) && parent::delete($user, $model);
    }
}
