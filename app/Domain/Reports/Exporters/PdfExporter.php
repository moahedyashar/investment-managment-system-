<?php

declare(strict_types=1);

namespace App\Domain\Reports\Exporters;

use App\Domain\Reports\ReportDataset;
use Barryvdh\DomPDF\Facade\Pdf;

final class PdfExporter implements Exporter
{
    public function extension(): string
    {
        return 'pdf';
    }

    public function mime(): string
    {
        return 'application/pdf';
    }

    public function export(ReportDataset $dataset): string
    {
        return Pdf::loadView('reports.pdf', ['report' => $dataset])
            ->setPaper('a4')
            ->output();
    }
}
