<?php

declare(strict_types=1);

namespace App\Domain\Investments;

use App\Domain\Ledger\Actions\TransferFunds;
use App\Domain\Ledger\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\InvestmentStatus;
use App\Models\Investment;
use Brick\Money\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Funds an investment (partially or fully) by transferring from the client's
 * wallet to the holding account, then recording the funded amount. Idempotent
 * at the ledger level via a per-call key; the investment's own funded total
 * guards against over-funding.
 */
final class FundInvestment implements Action
{
    use AsAction;

    public function handle(Investment $investment, Money $amount, ?int $initiatedBy = null): Investment
    {
        if (! in_array($investment->status, [InvestmentStatus::PendingApproval, InvestmentStatus::Active], true)) {
            throw new InvalidStateTransition('Only a pending or active investment can be funded.');
        }

        if ($investment->currency !== $amount->getCurrency()->getCurrencyCode()) {
            throw CurrencyMismatch::make($investment->currency, $amount->getCurrency()->getCurrencyCode());
        }

        if ($amount->getMinorAmount()->toInt() > $investment->remainingToFund()->getMinorAmount()->toInt()) {
            throw new InvalidStateTransition('Funding would exceed the committed investment amount.');
        }

        return DB::transaction(function () use ($investment, $amount, $initiatedBy): Investment {
            TransferFunds::run(
                from: $investment->account,
                to: $investment->holdingAccount,
                amount: $amount,
                idempotencyKey: (string) Str::uuid(),
                initiatedBy: $initiatedBy,
                description: "Funding investment {$investment->reference}",
            );

            $investment->increment('funded_minor', $amount->getMinorAmount()->toInt());

            return $investment->refresh();
        });
    }
}
