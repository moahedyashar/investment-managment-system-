<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\FeeRecorded;
use App\Domain\Ledger\Exceptions\CurrencyMismatch;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use Brick\Money\Money;

/**
 * Charges a fee against an account: debit the account, credit fee income.
 */
final class RecordFee implements Action
{
    use AsAction;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly SystemAccounts $system,
    ) {}

    public function handle(
        Account $account,
        Money $amount,
        string $idempotencyKey,
        ?int $initiatedBy = null,
        ?string $description = null,
        array $meta = [],
    ): Transaction {
        if ($account->currency !== $amount->getCurrency()->getCurrencyCode()) {
            throw CurrencyMismatch::make($account->currency, $amount->getCurrency()->getCurrencyCode());
        }

        $feeIncome = $this->system->feeIncome($account->currency);

        $transaction = $this->ledger->post(
            type: TransactionType::Fee,
            entries: [
                Entry::debit($account, $amount),
                Entry::credit($feeIncome, $amount),
            ],
            idempotencyKey: $idempotencyKey,
            headlineAmount: $amount,
            initiatedBy: $initiatedBy,
            description: $description ?? 'Fee',
            meta: $meta,
        );

        if ($transaction->wasRecentlyCreated) {
            FeeRecorded::dispatch($transaction);
        }

        return $transaction;
    }
}
