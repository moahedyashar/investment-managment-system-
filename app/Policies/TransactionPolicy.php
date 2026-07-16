<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TransactionPolicy extends BasePolicy
{
    protected string $subject = 'transaction';

    // Transactions are operated through the maker-checker workflow, never
    // edited or deleted directly.
    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    /**
     * Reconciliation is the accountant's job (transaction.create grant).
     */
    public function reconcile(User $user, Transaction $transaction): bool
    {
        return $user->can('transaction.create');
    }
}
