<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Models\Account;

/**
 * Per-account reconciliation: the cached snapshot balance vs the balance
 * recomputed from ledger lines. Any non-zero difference is a red flag.
 */
final class ReconciliationReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $accounts = Account::query()->with('snapshot')->orderBy('reference')->get();

        $inBalance = 0;
        $rows = [];

        foreach ($accounts as $account) {
            $snapshot = (int) ($account->snapshot?->balance_minor ?? 0);
            $fromLines = $account->balanceFromLines()->getMinorAmount()->toInt();
            $difference = $snapshot - $fromLines;

            if ($difference === 0) {
                $inBalance++;
            }

            $rows[] = [
                $account->reference,
                $account->purpose?->value,
                $this->money($snapshot, $account->currency),
                $this->money($fromLines, $account->currency),
                $this->money($difference, $account->currency),
            ];
        }

        return new ReportDataset(
            title: 'Reconciliation report',
            subtitle: 'Snapshot balance vs ledger-derived balance',
            columns: ['Account', 'Purpose', 'Snapshot', 'From ledger', 'Difference'],
            rows: $rows,
            totals: [
                'Accounts' => (string) $accounts->count(),
                'In balance' => $inBalance.' / '.$accounts->count(),
            ],
            filters: [],
            period: now()->format('M j, Y H:i'),
        );
    }
}
