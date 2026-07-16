<?php

declare(strict_types=1);

namespace App\Domain\Transactions;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;

/**
 * Checker step: reject a pending transaction with a reason. No money moves.
 */
final class RejectTransaction implements Action
{
    use AsAction;

    public function handle(Transaction $transaction, User $rejector, string $reason): Transaction
    {
        if ($transaction->status !== TransactionStatus::Pending) {
            throw new InvalidStateTransition('Only a pending transaction can be rejected.');
        }

        if ((int) $transaction->initiated_by === (int) $rejector->getKey()) {
            throw SelfApprovalNotAllowed::make();
        }

        $transaction->update([
            'status' => TransactionStatus::Rejected,
            'rejected_by' => $rejector->getKey(),
            'rejection_reason' => $reason,
        ]);

        return $transaction;
    }
}
