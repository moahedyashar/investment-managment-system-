<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Domain\Ledger\Exceptions\UnbalancedTransaction;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\BalanceSnapshot;
use App\Models\LedgerLine;
use App\Models\Transaction;
use Brick\Money\Money;
use Illuminate\Support\Facades\DB;

/**
 * The posting engine. Every money move funnels through {@see post()}, which:
 *  - is idempotent on the idempotency key (re-submission returns the original);
 *  - runs in a single DB transaction;
 *  - locks each affected balance snapshot FOR UPDATE (serialising concurrent
 *    writers, so a non-negative account can never be overdrawn by a race);
 *  - asserts the entries net to zero per currency (app-level, with a DB trigger
 *    as backstop);
 *  - writes immutable ledger lines and updates the snapshots;
 *  - enforces the negative-balance guard.
 */
final class Ledger
{
    /**
     * @param  array<int, Entry>  $entries
     */
    public function post(
        TransactionType $type,
        array $entries,
        string $idempotencyKey,
        ?Money $headlineAmount = null,
        ?int $initiatedBy = null,
        ?int $approvedBy = null,
        ?string $description = null,
        array $meta = [],
        ?Transaction $reverses = null,
        TransactionStatus $status = TransactionStatus::Settled,
    ): Transaction {
        return DB::transaction(function () use (
            $type, $entries, $idempotencyKey, $headlineAmount,
            $initiatedBy, $approvedBy, $description, $meta, $reverses, $status,
        ): Transaction {
            // Idempotency: a previously-posted key is a no-op.
            $existing = Transaction::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }

            $transaction = Transaction::create([
                'reference' => $this->nextReference(),
                'type' => $type,
                'status' => $status,
                'amount_minor' => $headlineAmount?->getMinorAmount()->toInt(),
                'currency' => $headlineAmount?->getCurrency()->getCurrencyCode(),
                'idempotency_key' => $idempotencyKey,
                'initiated_by' => $initiatedBy,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedBy !== null ? now() : null,
                'posted_at' => $status->hasPosted() ? now() : null,
                'reverses_transaction_id' => $reverses?->getKey(),
                'description' => $description,
                'meta' => $meta,
            ]);

            $this->writeEntries($transaction, $entries);

            // Return without refresh() so callers can rely on wasRecentlyCreated
            // to avoid re-dispatching domain events on an idempotent re-submit.
            return $transaction;
        });
    }

    /**
     * Posts the balanced lines for an already-created transaction (the
     * maker-checker flow: a pending header is created first, then settled on
     * approval). Marks it settled, recording the approver.
     *
     * @param  array<int, Entry>  $entries
     */
    public function settle(Transaction $transaction, array $entries, ?int $approvedBy = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $entries, $approvedBy): Transaction {
            $this->writeEntries($transaction, $entries);

            $transaction->update([
                'status' => TransactionStatus::Settled,
                'approved_by' => $approvedBy,
                'approved_at' => now(),
                'posted_at' => now(),
            ]);

            return $transaction;
        });
    }

    /**
     * Asserts balance, locks the affected snapshots, writes immutable lines and
     * updates the snapshots — enforcing the negative-balance guard.
     *
     * @param  array<int, Entry>  $entries
     */
    private function writeEntries(Transaction $transaction, array $entries): void
    {
        $this->assertBalanced($entries);

        // Lock the snapshots of every affected account in a deterministic order
        // to serialise writers and avoid deadlocks.
        $accountIds = collect($entries)
            ->map(fn (Entry $e): int => (int) $e->account->getKey())
            ->unique()
            ->sort()
            ->values();

        $snapshots = BalanceSnapshot::query()
            ->whereIn('account_id', $accountIds->all())
            ->orderBy('account_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('account_id');

        foreach ($entries as $entry) {
            LedgerLine::create([
                'transaction_id' => $transaction->getKey(),
                'account_id' => $entry->account->getKey(),
                'direction' => $entry->direction,
                'amount_minor' => $entry->amount->getMinorAmount()->toInt(),
                'currency' => $entry->amount->getCurrency()->getCurrencyCode(),
            ]);

            $snapshot = $snapshots[$entry->account->getKey()];
            $newBalance = (int) $snapshot->balance_minor + $entry->signedMinor();

            if ($newBalance < 0 && ! $entry->account->allow_negative) {
                throw InsufficientFunds::for($entry->account);
            }

            $snapshot->balance_minor = $newBalance;
            $snapshot->save();
        }
    }

    /**
     * @param  array<int, Entry>  $entries
     */
    private function assertBalanced(array $entries): void
    {
        if (count($entries) < 2) {
            throw UnbalancedTransaction::empty();
        }

        $byCurrency = [];
        foreach ($entries as $entry) {
            $currency = $entry->amount->getCurrency()->getCurrencyCode();
            $byCurrency[$currency] = ($byCurrency[$currency] ?? 0) + $entry->signedMinor();
        }

        foreach ($byCurrency as $net) {
            if ($net !== 0) {
                throw UnbalancedTransaction::make();
            }
        }
    }

    public function nextReference(): string
    {
        $next = (int) DB::selectOne("SELECT nextval('transaction_reference_seq') AS n")->n;

        return sprintf('TXN-%06d', $next);
    }
}
