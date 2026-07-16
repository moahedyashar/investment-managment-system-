<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Domain\Ledger\Actions\RecordFee;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Models\Account;
use App\Models\FeeRule;
use App\Models\Transaction;
use Brick\Money\Money;

/**
 * Computes a fee from a rule and posts it to the ledger (account → fee income).
 * Returns null when the computed fee is zero.
 */
final class ChargeFee implements Action
{
    use AsAction;

    public function handle(
        FeeRule $rule,
        Account $account,
        Money $basis,
        string $idempotencyKey,
        ?int $initiatedBy = null,
    ): ?Transaction {
        $fee = ComputeFee::run($rule, $basis);

        if ($fee->isZero()) {
            return null;
        }

        return RecordFee::run(
            account: $account,
            amount: $fee,
            idempotencyKey: $idempotencyKey,
            initiatedBy: $initiatedBy,
            description: $rule->fee_type->getLabel(),
            meta: ['fee_rule_id' => $rule->getKey(), 'fee_type' => $rule->fee_type->value],
        );
    }
}
