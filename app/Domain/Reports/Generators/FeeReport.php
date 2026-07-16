<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;

/**
 * Fees charged over a period. Filters: from, until.
 */
final class FeeReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $currency = (string) config('ims.base_currency');
        $from = $this->from($filters);
        $until = $this->until($filters);

        $fees = Transaction::query()
            ->with('account')
            ->where('type', TransactionType::Fee)
            ->where('status', TransactionStatus::Settled)
            ->when($from, fn ($q) => $q->where('posted_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('posted_at', '<=', $until))
            ->orderByDesc('id')
            ->get();

        $total = 0;
        $rows = [];

        foreach ($fees as $fee) {
            $total += (int) $fee->amount_minor;
            $rows[] = [
                $fee->posted_at?->format('Y-m-d'),
                $fee->reference,
                $fee->account?->reference,
                $fee->description,
                $this->money((int) $fee->amount_minor, (string) $fee->currency),
            ];
        }

        return new ReportDataset(
            title: 'Fee report',
            subtitle: null,
            columns: ['Date', 'Reference', 'Account', 'Description', 'Amount'],
            rows: $rows,
            totals: ['Total fees' => $this->money($total, $currency)],
            filters: [],
            period: $this->periodLabel($filters),
        );
    }
}
