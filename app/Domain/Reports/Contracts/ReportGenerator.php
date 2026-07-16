<?php

declare(strict_types=1);

namespace App\Domain\Reports\Contracts;

use App\Domain\Reports\ReportDataset;

/**
 * Produces a {@see ReportDataset} from a set of filters. Generators hold no
 * export concerns — the exporters render the dataset to PDF/CSV/XLSX.
 *
 * @phpstan-type Filters array<string, mixed>
 */
interface ReportGenerator
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function generate(array $filters): ReportDataset;
}
