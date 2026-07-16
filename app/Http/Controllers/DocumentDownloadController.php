<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a private document file. Reached only via a short-lived signed URL
 * ('signed' middleware) AND an authorization check ('download' policy ability),
 * so a leaked link still can't be used by an unauthorized user.
 */
class DocumentDownloadController extends Controller
{
    public function __invoke(Request $request, Document $document): StreamedResponse
    {
        abort_unless($request->user()?->can('download', $document) ?? false, 403);

        $disk = Storage::disk($document->disk);

        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, $document->original_filename);
    }
}
