<?php

declare(strict_types=1);

namespace App\Enums;

use App\Domain\Reports\Exporters\CsvExporter;
use App\Domain\Reports\Exporters\Exporter;
use App\Domain\Reports\Exporters\PdfExporter;
use App\Domain\Reports\Exporters\XlsxExporter;
use Filament\Support\Contracts\HasLabel;

enum ReportFormat: string implements HasLabel
{
    case Pdf = 'pdf';
    case Csv = 'csv';
    case Xlsx = 'xlsx';

    public function getLabel(): string
    {
        return strtoupper($this->value);
    }

    public function exporter(): Exporter
    {
        return match ($this) {
            self::Pdf => new PdfExporter,
            self::Csv => new CsvExporter,
            self::Xlsx => new XlsxExporter,
        };
    }
}
