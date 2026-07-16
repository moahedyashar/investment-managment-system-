<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\Authorization\Ability;
use App\Support\Authorization\PermissionRegistry;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Model;

/**
 * Template policy that maps Laravel's policy abilities onto the project's
 * "{subject}.{ability}" permissions. Later phases create one subclass per model
 * and set {@see $subject}; Super Admin short-circuits everything via the
 * Gate::before hook registered in AppServiceProvider.
 *
 * Mapping: viewAny/view -> view, create -> create, update -> edit,
 * delete/forceDelete/restore -> delete, plus custom export()/approve().
 */
abstract class BasePolicy
{
    use HandlesAuthorization;

    /**
     * The permission subject this policy guards (e.g. 'client').
     */
    protected string $subject;

    public function viewAny(User $user): bool
    {
        return $this->can($user, Ability::View);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->can($user, Ability::View);
    }

    public function create(User $user): bool
    {
        return $this->can($user, Ability::Create);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->can($user, Ability::Edit);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->can($user, Ability::Delete);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->can($user, Ability::Delete);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->can($user, Ability::Delete);
    }

    public function export(User $user): bool
    {
        return $this->can($user, Ability::Export);
    }

    public function approve(User $user, Model $model): bool
    {
        return $this->can($user, Ability::Approve);
    }

    protected function can(User $user, Ability $ability): bool
    {
        return $user->can(PermissionRegistry::name($this->subject, $ability));
    }
}
