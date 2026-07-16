<?php

declare(strict_types=1);

namespace App\Domain\Parties;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\PartyStatus;
use App\Models\Client;
use App\Models\Stakeholder;

/**
 * Transitions a party's lifecycle status. Activating a client for the first
 * time stamps its onboarding date. The change is recorded by the model's audit
 * trail.
 */
final class ChangePartyStatus implements Action
{
    use AsAction;

    public function handle(Client|Stakeholder $party, PartyStatus $status): Client|Stakeholder
    {
        $party->status = $status;

        if ($party instanceof Client
            && $status === PartyStatus::Active
            && is_null($party->onboarded_at)
        ) {
            $party->onboarded_at = now();
        }

        $party->save();

        return $party;
    }
}
