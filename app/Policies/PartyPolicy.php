<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Adds relationship-manager ownership checks on top of the permission mapping.
 * A scoped RM may only view/update/delete the parties assigned to them; the
 * global RelationshipManagerScope enforces the same on list queries.
 */
abstract class PartyPolicy extends BasePolicy
{
    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) && $this->managesParty($user, $model);
    }

    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model) && $this->managesParty($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model) && $this->managesParty($user, $model);
    }

    protected function managesParty(User $user, Model $model): bool
    {
        if (! $user->isRelationshipManagerScoped()) {
            return true;
        }

        return (int) $model->getAttribute('relationship_manager_id') === (int) $user->getKey();
    }
}
