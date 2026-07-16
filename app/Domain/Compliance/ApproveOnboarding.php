<?php

declare(strict_types=1);

namespace App\Domain\Compliance;

use App\Domain\Compliance\Events\ClientOnboarded;
use App\Domain\Parties\ChangePartyStatus;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\KycStatus;
use App\Enums\PartyStatus;
use App\Models\ComplianceCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Approves a client's onboarding. Requires the case to be in review and the KYC
 * document checklist to be complete; on success the client is activated.
 */
final class ApproveOnboarding implements Action
{
    use AsAction;

    public function handle(ComplianceCase $case, User $reviewer): ComplianceCase
    {
        if (! $case->status->canTransitionTo(KycStatus::Approved)) {
            throw InvalidStateTransition::between($case->status->value, KycStatus::Approved->value);
        }

        if (! $case->client->kycChecklist()['complete']) {
            throw new InvalidStateTransition('Cannot approve onboarding: required KYC documents are not all verified.');
        }

        return DB::transaction(function () use ($case, $reviewer): ComplianceCase {
            $case->forceFill([
                'status' => KycStatus::Approved,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'decision_reason' => null,
            ])->save();

            ChangePartyStatus::run($case->client, PartyStatus::Active);

            ClientOnboarded::dispatch($case->client);

            return $case;
        });
    }
}
