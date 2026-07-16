<?php

declare(strict_types=1);

namespace App\Domain\Compliance;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\KycStatus;
use App\Models\ComplianceCase;
use App\Models\User;

/**
 * Rejects a client's onboarding with a recorded reason.
 */
final class RejectOnboarding implements Action
{
    use AsAction;

    public function handle(ComplianceCase $case, User $reviewer, string $reason): ComplianceCase
    {
        if (! $case->status->canTransitionTo(KycStatus::Rejected)) {
            throw InvalidStateTransition::between($case->status->value, KycStatus::Rejected->value);
        }

        $case->forceFill([
            'status' => KycStatus::Rejected,
            'reviewed_by' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'decision_reason' => $reason,
        ])->save();

        return $case;
    }
}
