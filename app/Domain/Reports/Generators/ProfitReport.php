<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Models\DistributionAllocation;

/**
 * Profit distributed to clients over a period. Filters: from, until.
 */
final class ProfitReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $currency = (string) config('ims.base_currency');
        $from = $this->from($filters);
        $until = $this->until($filters);

        $allocations = DistributionAllocation::query()
            ->with(['distribution', 'client'])
            ->whereHas('distribution', function ($q) use ($from, $until): void {
                $q->whereNotNull('distributed_at')
                    ->when($from, fn ($q) => $q->where('distributed_at', '>=', $from))
                    ->when($until, fn ($q) => $q->where('distributed_at', '<=', $until));
            })
            ->orderByDesc('id')
            ->get();

        $gross = 0;
        $fee = 0;
        $tax = 0;
        $net = 0;
        $rows = [];

        foreach ($allocations as $allocation) {
            $gross += (int) $allocation->gross_share_minor;
            $fee += (int) $allocation->fee_minor;
            $tax += (int) $allocation->tax_minor;
            $net += (int) $allocation->net_share_minor;

            $rows[] = [
                $allocation->distribution?->reference,
                $allocation->client?->full_name,
                $this->money((int) $allocation->gross_share_minor, $allocation->currency),
                $this->money((int) $allocation->fee_minor, $allocation->currency),
                $this->money((int) $allocation->tax_minor, $allocation->currency),
                $this->money((int) $allocation->net_share_minor, $allocation->currency),
            ];
        }

        return new ReportDataset(
            title: 'Profit report',
            subtitle: null,
            columns: ['Distribution', 'Client', 'Gross', 'Fee', 'Tax', 'Net'],
            rows: $rows,
            totals: [
                'Gross' => $this->money($gross, $currency),
                'Performance fees' => $this->money($fee, $currency),
                'Tax withheld' => $this->money($tax, $currency),
                'Net distributed' => $this->money($net, $currency),
            ],
            filters: [],
            period: $this->periodLabel($filters),
        );
    }
}
