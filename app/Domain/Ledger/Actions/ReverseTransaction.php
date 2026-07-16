<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\TransactionReversed;
use App\Domain\Ledger\Ledger;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\LedgerLine;
use App\Models\Transaction;

/**
 * Reverses a settled transaction by posting compensating lines (each original
 * line in the opposite direction). The original lines are left intact — a
 * reversal is a new, linked transaction. The original is marked "reversed".
 */
final class ReverseTransaction implements Action
{
    use AsAction;

    public function __construct(private readonly Ledger $ledger) {}

    public function handle(
        Transaction $original,
        string $idempotencyKey,
        ?int $initiatedBy = null,
        ?string $reason = null,
    ): Transaction {
        if ($original->status !== TransactionStatus::Settled) {
            throw new InvalidStateTransition('Only settled transactions can be reversed.');
        }

        if ($original->isReversed()) {
            throw new InvalidStateTransition('Transaction has already been reversed.');
        }

        $original->loadMissing('lines.account');

        $entries = $original->lines
            ->map(fn (LedgerLine $line): Entry => new Entry(
                $line->account,
                $line->direction->opposite(),
                $line->amount,
            ))
            ->all();

        $reversal = $this->ledger->post(
            type: TransactionType::Reversal,
            entries: $entries,
            idempotencyKey: $idempotencyKey,
            headlineAmount: $original->amount,
            initiatedBy: $initiatedBy,
            description: $reason ?? "Reversal of {$original->reference}",
            reverses: $original,
        );

        if ($reversal->wasRecentlyCreated) {
            $original->update(['status' => TransactionStatus::Reversed]);
            TransactionReversed::dispatch($reversal, $original);
        }

        return $reversal;
    }
}
