<?php

declare(strict_types=1);

namespace App\Domain\Compliance;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\KycStatus;
use App\Models\ComplianceCase;

/**
 * Submits a client's onboarding case for compliance review (pending → in-review).
 */
final class SubmitForReview implements Action
{
    use AsAction;

    public function handle(ComplianceCase $case): ComplianceCase
    {
        if (! $case->status->canTransitionTo(KycStatus::InReview)) {
            throw InvalidStateTransition::between($case->status->value, KycStatus::InReview->value);
        }

        $case->forceFill([
            'status' => KycStatus::InReview,
            'submitted_at' => now(),
            'decision_reason' => null,
        ])->save();

        return $case;
    }
}
