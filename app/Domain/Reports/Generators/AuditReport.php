<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use Spatie\Activitylog\Models\Activity;

/**
 * Audit-trail entries over a period. Filters: from, until, log_name?.
 */
final class AuditReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $from = $this->from($filters);
        $until = $this->until($filters);

        $activities = Activity::query()
            ->with('causer')
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('created_at', '<=', $until))
            ->when($filters['log_name'] ?? null, fn ($q, $log) => $q->where('log_name', $log))
            ->latest('id')
            ->limit(5000)
            ->get();

        $rows = $activities->map(fn (Activity $a): array => [
            $a->created_at?->format('Y-m-d H:i:s'),
            $a->log_name,
            $a->event,
            $a->description,
            $a->causer?->name ?? 'System',
        ])->all();

        return new ReportDataset(
            title: 'Audit report',
            subtitle: null,
            columns: ['When', 'Log', 'Event', 'Description', 'Actor'],
            rows: $rows,
            totals: ['Entries' => (string) count($rows)],
            filters: array_filter(['Log' => $filters['log_name'] ?? null]),
            period: $this->periodLabel($filters),
        );
    }
}
