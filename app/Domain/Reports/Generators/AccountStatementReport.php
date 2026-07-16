<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Enums\LedgerDirection;
use App\Models\Account;
use App\Models\LedgerLine;

/**
 * A single account's ledger movements over a period, with a running balance and
 * opening/closing totals. Filters: account_id, from, until.
 */
final class AccountStatementReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $account = Account::query()->with('owner')->findOrFail($filters['account_id']);
        $from = $this->from($filters);
        $until = $this->until($filters);

        // Opening balance is the net of everything BEFORE the period start.
        // With no start date there is no prior period, so opening is zero.
        $opening = $from === null ? 0 : (int) LedgerLine::query()
            ->where('account_id', $account->id)
            ->where('created_at', '<', $from)
            ->selectRaw("COALESCE(SUM(CASE WHEN direction='credit' THEN amount_minor ELSE -amount_minor END),0) AS n")
            ->value('n');

        $lines = LedgerLine::query()
            ->with('transaction')
            ->where('account_id', $account->id)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('created_at', '<=', $until))
            ->orderBy('id')
            ->get();

        $running = $opening;
        $debits = 0;
        $credits = 0;
        $rows = [];

        foreach ($lines as $line) {
            $running += $line->signedMinor();
            $isCredit = $line->direction === LedgerDirection::Credit;
            $debits += $isCredit ? 0 : (int) $line->amount_minor;
            $credits += $isCredit ? (int) $line->amount_minor : 0;

            $rows[] = [
                $line->created_at->format('Y-m-d H:i'),
                $line->transaction?->reference,
                $line->transaction?->type?->value,
                $isCredit ? '' : $this->money((int) $line->amount_minor, $account->currency),
                $isCredit ? $this->money((int) $line->amount_minor, $account->currency) : '',
                $this->money($running, $account->currency),
            ];
        }

        return new ReportDataset(
            title: 'Account statement',
            subtitle: $account->reference.' — '.($account->owner?->getAttribute('full_name') ?? $account->name),
            columns: ['Date', 'Reference', 'Type', 'Debit', 'Credit', 'Balance'],
            rows: $rows,
            totals: [
                'Opening balance' => $this->money($opening, $account->currency),
                'Total debits' => $this->money($debits, $account->currency),
                'Total credits' => $this->money($credits, $account->currency),
                'Closing balance' => $this->money($running, $account->currency),
            ],
            filters: ['Account' => $account->reference],
            period: $this->periodLabel($filters),
        );
    }
}
