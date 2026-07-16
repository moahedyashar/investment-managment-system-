<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\FundsDeposited;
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
 * Deposits funds into an account: debit external clearing, credit the account.
 */
final class DepositFunds implements Action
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
    ): Transaction {
        if ($account->currency !== $amount->getCurrency()->getCurrencyCode()) {
            throw CurrencyMismatch::make($account->currency, $amount->getCurrency()->getCurrencyCode());
        }

        $clearing = $this->system->externalClearing($account->currency);

        $transaction = $this->ledger->post(
            type: TransactionType::Deposit,
            entries: [
                Entry::debit($clearing, $amount),
                Entry::credit($account, $amount),
            ],
            idempotencyKey: $idempotencyKey,
            headlineAmount: $amount,
            initiatedBy: $initiatedBy,
            description: $description ?? 'Deposit',
        );

        if ($transaction->wasRecentlyCreated) {
            FundsDeposited::dispatch($transaction);
        }

        return $transaction;
    }
}
