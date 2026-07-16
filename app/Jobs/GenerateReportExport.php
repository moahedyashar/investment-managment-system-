<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Reports\RunReport;
use App\Enums\ExportStatus;
use App\Models\ReportExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Generates a report export to a private disk (the "download when ready"
 * pattern). On failure the export is flagged so the UI can show the error.
 */
class GenerateReportExport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $exportId) {}

    public function handle(): void
    {
        $export = ReportExport::find($this->exportId);

        if ($export === null) {
            return;
        }

        $export->update(['status' => ExportStatus::Processing]);

        try {
            $dataset = RunReport::run($export->type, $export->filters ?? [], $export->user_id);
            $contents = $export->format->exporter()->export($dataset);

            $filename = Str::slug($export->type->value).'-'.now()->format('Ymd-His').'.'.$export->format->value;
            $path = "exports/{$export->id}/{$filename}";

            Storage::disk('local')->put($path, $contents);

            $export->update([
                'status' => ExportStatus::Ready,
                'disk' => 'local',
                'path' => $path,
                'filename' => $filename,
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $export->update(['status' => ExportStatus::Failed, 'error' => $e->getMessage()]);

            report($e);
        }
    }
}
