<?php

declare(strict_types=1);

namespace App\Domain\Reports\Exporters;

use App\Domain\Reports\ReportDataset;

interface Exporter
{
    public function extension(): string;

    public function mime(): string;

    /**
     * Render the dataset to the export format, returning the file contents.
     */
    public function export(ReportDataset $dataset): string;
}
