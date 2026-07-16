<?php

declare(strict_types=1);

namespace App\Domain\Reports\Exporters;

use App\Domain\Reports\ReportDataset;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

final class XlsxExporter implements Exporter
{
    public function extension(): string
    {
        return 'xlsx';
    }

    public function mime(): string
    {
        return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }

    public function export(ReportDataset $dataset): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rpt').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([$dataset->title]));
        if ($dataset->period !== null) {
            $writer->addRow(Row::fromValues(['Period', $dataset->period]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues($dataset->columns));

        foreach ($dataset->rows as $row) {
            $writer->addRow(Row::fromValues(array_map(static fn ($v) => $v ?? '', $row)));
        }

        if ($dataset->totals !== []) {
            $writer->addRow(Row::fromValues([]));
            foreach ($dataset->totals as $label => $value) {
                $writer->addRow(Row::fromValues([$label, $value]));
            }
        }

        $writer->close();

        $contents = (string) file_get_contents($path);
        @unlink($path);

        return $contents;
    }
}
