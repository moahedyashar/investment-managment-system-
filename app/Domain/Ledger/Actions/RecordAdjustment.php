<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\AdjustmentRecorded;
use App\Domain\Ledger\Exceptions\CurrencyMismatch;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\LedgerDirection;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use Brick\Money\Money;

/**
 * Manual balance adjustment against the suspense account, with a recorded
 * reason. `$direction` is the effect on the target account (credit = increase).
 */
final class RecordAdjustment implements Action
{
    use AsAction;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly SystemAccounts $system,
    ) {}

    public function handle(
        Account $account,
        Money $amount,
        LedgerDirection $direction,
        string $idempotencyKey,
        ?int $initiatedBy = null,
        ?string $reason = null,
    ): Transaction {
        if ($account->currency !== $amount->getCurrency()->getCurrencyCode()) {
            throw CurrencyMismatch::make($account->currency, $amount->getCurrency()->getCurrencyCode());
        }

        $suspense = $this->system->suspense($account->currency);

        $transaction = $this->ledger->post(
            type: TransactionType::Adjustment,
            entries: [
                new Entry($account, $direction, $amount),
                new Entry($suspense, $direction->opposite(), $amount),
            ],
            idempotencyKey: $idempotencyKey,
            headlineAmount: $amount,
            initiatedBy: $initiatedBy,
            description: $reason ?? 'Adjustment',
            meta: ['reason' => $reason, 'direction' => $direction->value],
        );

        if ($transaction->wasRecentlyCreated) {
            AdjustmentRecorded::dispatch($transaction);
        }

        return $transaction;
    }
}
