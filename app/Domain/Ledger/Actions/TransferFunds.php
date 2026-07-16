<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\FundsTransferred;
use App\Domain\Ledger\Exceptions\CurrencyMismatch;
use App\Domain\Ledger\Ledger;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use Brick\Money\Money;

/**
 * Internal, same-currency transfer: debit the source, credit the destination.
 * Cross-currency conversion is added in Phase 11.
 */
final class TransferFunds implements Action
{
    use AsAction;

    public function __construct(private readonly Ledger $ledger) {}

    public function handle(
        Account $from,
        Account $to,
        Money $amount,
        string $idempotencyKey,
        ?int $initiatedBy = null,
        ?string $description = null,
    ): Transaction {
        $currency = $amount->getCurrency()->getCurrencyCode();

        if ($from->currency !== $currency) {
            throw CurrencyMismatch::make($from->currency, $currency);
        }

        if ($to->currency !== $currency) {
            throw CurrencyMismatch::make($to->currency, $currency);
        }

        $transaction = $this->ledger->post(
            type: TransactionType::Transfer,
            entries: [
                Entry::debit($from, $amount),
                Entry::credit($to, $amount),
            ],
            idempotencyKey: $idempotencyKey,
            headlineAmount: $amount,
            initiatedBy: $initiatedBy,
            description: $description ?? 'Transfer',
            meta: ['from_account_id' => $from->getKey(), 'to_account_id' => $to->getKey()],
        );

        if ($transaction->wasRecentlyCreated) {
            FundsTransferred::dispatch($transaction);
        }

        return $transaction;
    }
}
