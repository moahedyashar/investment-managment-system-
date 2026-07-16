<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Models\Investment;

/**
 * Summary of investments. Filters: client_id?, status?.
 */
final class InvestmentSummaryReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $currency = (string) config('ims.base_currency');

        $investments = Investment::query()
            ->with(['client', 'product'])
            ->when($filters['client_id'] ?? null, fn ($q, $id) => $q->where('client_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')
            ->get();

        $invested = 0;
        $funded = 0;
        $realized = 0;
        $rows = [];

        foreach ($investments as $investment) {
            $invested += (int) $investment->amount_minor;
            $funded += (int) $investment->funded_minor;
            $realized += (int) $investment->realized_return_minor;

            $rows[] = [
                $investment->reference,
                $investment->client?->full_name,
                $investment->product?->name,
                $this->money((int) $investment->amount_minor, $investment->currency),
                $this->money((int) $investment->funded_minor, $investment->currency),
                $investment->status?->getLabel(),
                $this->money((int) $investment->realized_return_minor, $investment->currency),
            ];
        }

        return new ReportDataset(
            title: 'Investment summary',
            subtitle: null,
            columns: ['Reference', 'Client', 'Product', 'Committed', 'Funded', 'Status', 'Realized return'],
            rows: $rows,
            totals: [
                'Total committed' => $this->money($invested, $currency),
                'Total funded' => $this->money($funded, $currency),
                'Total realized return' => $this->money($realized, $currency),
            ],
            filters: array_filter([
                'Status' => $filters['status'] ?? null,
            ]),
            period: 'All time',
        );
    }
}
