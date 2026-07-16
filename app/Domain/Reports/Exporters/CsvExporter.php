<?php

declare(strict_types=1);

namespace App\Domain\Reports\Exporters;

use App\Domain\Reports\ReportDataset;

final class CsvExporter implements Exporter
{
    public function extension(): string
    {
        return 'csv';
    }

    public function mime(): string
    {
        return 'text/csv';
    }

    public function export(ReportDataset $dataset): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, [$dataset->title]);
        if ($dataset->subtitle !== null) {
            fputcsv($handle, [$dataset->subtitle]);
        }
        if ($dataset->period !== null) {
            fputcsv($handle, ['Period', $dataset->period]);
        }
        foreach ($dataset->filters as $label => $value) {
            fputcsv($handle, ['Filter: '.$label, $value]);
        }

        fputcsv($handle, []);
        fputcsv($handle, $dataset->columns);

        foreach ($dataset->rows as $row) {
            fputcsv($handle, array_map(static fn ($v) => $v ?? '', $row));
        }

        if ($dataset->totals !== []) {
            fputcsv($handle, []);
            foreach ($dataset->totals as $label => $value) {
                fputcsv($handle, [$label, $value]);
            }
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }
}
