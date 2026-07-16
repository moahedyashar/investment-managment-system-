<?php

declare(strict_types=1);

namespace App\Domain\Investments;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\InvestmentStatus;
use App\Models\Investment;

final class SubmitInvestmentForApproval implements Action
{
    use AsAction;

    public function handle(Investment $investment): Investment
    {
        if (! $investment->status->canTransitionTo(InvestmentStatus::PendingApproval)) {
            throw InvalidStateTransition::between($investment->status->value, InvestmentStatus::PendingApproval->value);
        }

        $investment->update(['status' => InvestmentStatus::PendingApproval]);

        return $investment;
    }
}
