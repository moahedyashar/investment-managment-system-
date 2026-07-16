<?php

declare(strict_types=1);

namespace App\Domain\Investments;

use App\Domain\Investments\Events\InvestmentExited;
use App\Domain\Ledger\Actions\RecordFee;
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
 * Early-exits an active investment: returns the funded principal from holding to
 * the client wallet, then charges the product's early-exit fee (if any) from the
 * wallet to fee income. Marks the investment exited.
 */
final class ExitInvestment implements Action
{
    use AsAction;

    public function handle(Investment $investment, ?string $reason = null, ?int $initiatedBy = null): Investment
    {
        if ($investment->status !== InvestmentStatus::Active) {
            throw new InvalidStateTransition('Only an active investment can be exited.');
        }

        return DB::transaction(function () use ($investment, $reason, $initiatedBy): Investment {
            $fundedMinor = (int) $investment->funded_minor;
            $currency = $investment->currency;

            if ($fundedMinor > 0) {
                TransferFunds::run(
                    from: $investment->holdingAccount,
                    to: $investment->account,
                    amount: Money::ofMinor($fundedMinor, $currency),
                    idempotencyKey: (string) Str::uuid(),
                    initiatedBy: $initiatedBy,
                    description: "Early-exit principal return {$investment->reference}",
                );

                $feeMinor = intdiv($fundedMinor * (int) $investment->product->early_exit_fee_bps, 10_000);

                if ($feeMinor > 0) {
                    RecordFee::run(
                        account: $investment->account,
                        amount: Money::ofMinor($feeMinor, $currency),
                        idempotencyKey: (string) Str::uuid(),
                        initiatedBy: $initiatedBy,
                        description: "Early-exit fee {$investment->reference}",
                    );
                }
            }

            $investment->update([
                'status' => InvestmentStatus::Exited,
                'exit_reason' => $reason,
            ]);

            InvestmentExited::dispatch($investment);

            return $investment;
        });
    }
}
