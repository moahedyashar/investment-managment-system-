<?php

declare(strict_types=1);

namespace App\Domain\Transactions;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\ReconciliationStatus;
use App\Models\Transaction;
use App\Models\User;

/**
 * Marks a settled transaction as reconciled against the bank.
 */
final class MarkReconciled implements Action
{
    use AsAction;

    public function handle(Transaction $transaction, User $user): Transaction
    {
        $transaction->update([
            'reconciliation_status' => ReconciliationStatus::Reconciled,
            'reconciled_at' => now(),
            'reconciled_by' => $user->getKey(),
        ]);

        return $transaction;
    }
}
