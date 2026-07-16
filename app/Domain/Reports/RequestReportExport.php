<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\ExportStatus;
use App\Enums\ReportFormat;
use App\Enums\ReportType;
use App\Jobs\GenerateReportExport;
use App\Models\ReportExport;

/**
 * Records an export request and queues its generation (download when ready).
 */
final class RequestReportExport implements Action
{
    use AsAction;

    public function handle(ReportType $type, ReportFormat $format, array $filters, int $userId): ReportExport
    {
        $export = ReportExport::create([
            'user_id' => $userId,
            'type' => $type,
            'format' => $format,
            'filters' => $filters,
            'status' => ExportStatus::Pending,
        ]);

        GenerateReportExport::dispatch($export->id);

        return $export;
    }
}
