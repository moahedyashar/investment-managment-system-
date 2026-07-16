<?php

declare(strict_types=1);

namespace App\Domain\Investments;

use App\Domain\Investments\Events\InvestmentMatured;
use App\Domain\Ledger\Actions\TransferFunds;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\InvestmentStatus;
use App\Models\Investment;
use Brick\Money\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Matures an active investment: returns the funded principal from the holding
 * account to the client wallet and marks it matured. Profit distribution is
 * handled separately in Phase 7.
 */
final class MatureInvestment implements Action
{
    use AsAction;

    public function handle(Investment $investment, ?int $initiatedBy = null): Investment
    {
        if ($investment->status !== InvestmentStatus::Active) {
            throw new InvalidStateTransition('Only an active investment can mature.');
        }

        return DB::transaction(function () use ($investment, $initiatedBy): Investment {
            $principal = Money::ofMinor((int) $investment->funded_minor, $investment->currency);

            if ($principal->getMinorAmount()->toInt() > 0) {
                TransferFunds::run(
                    from: $investment->holdingAccount,
                    to: $investment->account,
                    amount: $principal,
                    idempotencyKey: (string) Str::uuid(),
                    initiatedBy: $initiatedBy,
                    description: "Maturity principal return {$investment->reference}",
                );
            }

            $investment->update(['status' => InvestmentStatus::Matured]);

            InvestmentMatured::dispatch($investment);

            return $investment;
        });
    }
}
