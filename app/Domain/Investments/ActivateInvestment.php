<?php

declare(strict_types=1);

namespace App\Domain\Investments;

use App\Domain\Investments\Events\InvestmentActivated;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Enums\InvestmentStatus;
use App\Models\Investment;
use App\Models\User;

/**
 * Checker step: approve and activate a fully-funded investment. The approver
 * may not be the user who registered it. Sets the start and maturity dates.
 */
final class ActivateInvestment implements Action
{
    use AsAction;

    public function handle(Investment $investment, User $approver): Investment
    {
        if ($investment->status !== InvestmentStatus::PendingApproval) {
            throw new InvalidStateTransition('Only a pending investment can be activated.');
        }

        if ($investment->created_by !== null && (int) $investment->created_by === (int) $approver->getKey()) {
            throw SelfApprovalNotAllowed::make();
        }

        if (! $investment->isFullyFunded()) {
            throw new InvalidStateTransition('An investment must be fully funded before activation.');
        }

        $start = today();
        $duration = $investment->product->duration_days;

        $investment->update([
            'status' => InvestmentStatus::Active,
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
            'start_date' => $start,
            'maturity_date' => $duration !== null ? $start->copy()->addDays($duration) : null,
        ]);

        InvestmentActivated::dispatch($investment);

        return $investment;
    }
}
