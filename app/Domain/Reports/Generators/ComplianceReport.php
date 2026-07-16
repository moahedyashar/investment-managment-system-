<?php

declare(strict_types=1);

namespace App\Domain\Reports\Generators;

use App\Domain\Reports\ReportDataset;
use App\Models\ComplianceCase;

/**
 * Onboarding / KYC status across clients. Filters: status?.
 */
final class ComplianceReport extends Report
{
    public function generate(array $filters): ReportDataset
    {
        $cases = ComplianceCase::query()
            ->with(['client', 'reviewedBy'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')
            ->get();

        $approved = 0;
        $rows = [];

        foreach ($cases as $case) {
            $checklist = $case->client?->kycChecklist() ?? ['complete' => false];
            if ($case->status->value === 'approved') {
                $approved++;
            }

            $rows[] = [
                $case->client?->reference,
                $case->client?->full_name,
                $case->status?->getLabel(),
                $checklist['complete'] ? 'Yes' : 'No',
                $case->submitted_at?->format('Y-m-d') ?? '—',
                $case->reviewedBy?->name ?? '—',
            ];
        }

        return new ReportDataset(
            title: 'Compliance report',
            subtitle: null,
            columns: ['Reference', 'Client', 'Status', 'KYC complete', 'Submitted', 'Reviewer'],
            rows: $rows,
            totals: [
                'Cases' => (string) $cases->count(),
                'Approved' => (string) $approved,
            ],
            filters: array_filter(['Status' => $filters['status'] ?? null]),
            period: now()->format('M j, Y'),
        );
    }
}
