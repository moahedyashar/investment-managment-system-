<?php

declare(strict_types=1);

namespace App\Domain\Parties;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Models\Client;
use App\Models\Stakeholder;

/**
 * (Re)assigns the relationship manager for a party. Passing null unassigns.
 */
final class AssignRelationshipManager implements Action
{
    use AsAction;

    public function handle(Client|Stakeholder $party, ?int $relationshipManagerId): Client|Stakeholder
    {
        $party->relationship_manager_id = $relationshipManagerId;
        $party->save();

        return $party;
    }
}
