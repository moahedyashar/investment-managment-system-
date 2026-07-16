<?php

declare(strict_types=1);

namespace App\Domain\Transactions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\FundsDeposited;
use App\Domain\Ledger\Events\FundsTransferred;
use App\Domain\Ledger\Events\FundsWithdrawn;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Brick\Money\Money;

/**
 * Checker step: approve a pending transaction. Enforces that the approver is
 * not the initiator, posts the balanced ledger lines (settling the transaction)
 * and dispatches the matching domain event.
 */
final class ApproveTransaction implements Action
{
    use AsAction;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly SystemAccounts $system,
    ) {}

    public function handle(Transaction $transaction, User $approver): Transaction
    {
        if ($transaction->status !== TransactionStatus::Pending) {
            throw new InvalidStateTransition('Only a pending transaction can be approved.');
        }

        if ((int) $transaction->initiated_by === (int) $approver->getKey()) {
            throw SelfApprovalNotAllowed::make();
        }

        $settled = $this->ledger->settle($transaction, $this->entriesFor($transaction), $approver->getKey());

        match ($settled->type) {
            TransactionType::Deposit => FundsDeposited::dispatch($settled),
            TransactionType::Withdrawal => FundsWithdrawn::dispatch($settled),
            TransactionType::Transfer => FundsTransferred::dispatch($settled),
            default => null,
        };

        return $settled;
    }

    /**
     * @return array<int, Entry>
     */
    private function entriesFor(Transaction $transaction): array
    {
        $amount = Money::ofMinor((int) $transaction->amount_minor, (string) $transaction->currency);
        $account = $transaction->account;
        $clearing = $this->system->externalClearing((string) $transaction->currency);

        return match ($transaction->type) {
            TransactionType::Deposit => [
                Entry::debit($clearing, $amount),
                Entry::credit($account, $amount),
            ],
            TransactionType::Withdrawal => [
                Entry::debit($account, $amount),
                Entry::credit($clearing, $amount),
            ],
            TransactionType::Transfer => [
                Entry::debit($account, $amount),
                Entry::credit($transaction->counterAccount, $amount),
            ],
            default => throw new InvalidStateTransition("Transaction type {$transaction->type->value} cannot be approved through this workflow."),
        };
    }
}
