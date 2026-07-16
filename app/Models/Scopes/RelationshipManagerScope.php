<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Restricts party records to those assigned to the current user when that user
 * is a (pure) Relationship Manager. Managers, admins and auditors see everyone.
 *
 * Applied to models that expose a `relationship_manager_id` column.
 */
class RelationshipManagerScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if ($user instanceof User && $user->isRelationshipManagerScoped()) {
            $builder->where($model->getTable().'.relationship_manager_id', $user->getKey());
        }
    }
}
