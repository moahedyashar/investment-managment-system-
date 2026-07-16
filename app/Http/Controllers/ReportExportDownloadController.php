<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a finished report export. Reached only via a short-lived signed URL,
 * and only by the user who requested it — so a client can never download
 * another party's export.
 */
class ReportExportDownloadController extends Controller
{
    public function __invoke(Request $request, ReportExport $export): StreamedResponse
    {
        abort_unless($export->isReady(), 404);
        abort_unless((int) $export->user_id === (int) $request->user()?->getKey(), 403);

        $disk = Storage::disk($export->disk);

        abort_unless($disk->exists((string) $export->path), 404);

        return $disk->download((string) $export->path, (string) $export->filename);
    }
}
