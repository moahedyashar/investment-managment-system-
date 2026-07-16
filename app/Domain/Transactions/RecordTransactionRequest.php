<?php

declare(strict_types=1);

namespace App\Domain\Transactions;

use App\Domain\Ledger\Exceptions\CurrencyMismatch;
use App\Domain\Ledger\Ledger;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Transactions\Events\TransactionRequested;
use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use Brick\Money\Money;
use Illuminate\Support\Str;

/**
 * Creates a PENDING transaction request (maker step). No ledger lines are
 * posted yet — that happens on approval. Returns the pending transaction.
 */
final class RecordTransactionRequest implements Action
{
    use AsAction;

    public function __construct(private readonly Ledger $ledger) {}

    public function handle(
        TransactionType $type,
        Account $account,
        Money $amount,
        ?int $initiatedBy = null,
        ?Account $counterAccount = null,
        ?string $paymentMethod = null,
        ?string $bankReference = null,
        ?string $description = null,
    ): Transaction {
        $currency = $amount->getCurrency()->getCurrencyCode();

        if ($account->currency !== $currency) {
            throw CurrencyMismatch::make($account->currency, $currency);
        }

        if ($type === TransactionType::Transfer) {
            if ($counterAccount === null) {
                throw new \InvalidArgumentException('A transfer requires a destination account.');
            }
            if ($counterAccount->currency !== $currency) {
                throw CurrencyMismatch::make($counterAccount->currency, $currency);
            }
        }

        $transaction = Transaction::create([
            'reference' => $this->ledger->nextReference(),
            'type' => $type,
            'status' => TransactionStatus::Pending,
            'amount_minor' => $amount->getMinorAmount()->toInt(),
            'currency' => $currency,
            'account_id' => $account->getKey(),
            'counter_account_id' => $counterAccount?->getKey(),
            'idempotency_key' => (string) Str::uuid(),
            'initiated_by' => $initiatedBy,
            'description' => $description,
            'payment_method' => $paymentMethod,
            'bank_reference' => $bankReference,
            'reconciliation_status' => ReconciliationStatus::Unreconciled,
        ]);

        TransactionRequested::dispatch($transaction);

        return $transaction;
    }
}
