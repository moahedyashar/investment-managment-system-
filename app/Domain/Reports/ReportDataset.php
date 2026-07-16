<?php

declare(strict_types=1);

namespace App\Domain\Reports;

/**
 * The shape every report produces: a titled, period-scoped table with totals
 * and a filter summary. Consumed by the PDF/CSV exporters and the preview.
 */
final readonly class ReportDataset
{
    /**
     * @param  array<int, string>  $columns  ordered column headers
     * @param  array<int, array<int, string|int|float|null>>  $rows  rows aligned to $columns
     * @param  array<string, string>  $totals  label => formatted value
     * @param  array<string, string>  $filters  label => value (the applied-filter summary)
     */
    public function __construct(
        public string $title,
        public ?string $subtitle,
        public array $columns,
        public array $rows,
        public array $totals = [],
        public array $filters = [],
        public ?string $period = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->rows === [];
    }
}
