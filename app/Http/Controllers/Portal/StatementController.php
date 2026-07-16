<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Domain\Reports\Exporters\PdfExporter;
use App\Domain\Reports\RunReport;
use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Lets a signed-in investor download their own account statement only. The
 * client is resolved from the authenticated user, so a client can never request
 * another party's data.
 */
class StatementController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $client = Client::query()->where('portal_user_id', $request->user()?->getKey())->first();

        abort_if($client === null, 404, 'No client profile is linked to your account.');

        $dataset = RunReport::run(
            ReportType::ClientStatement,
            ['client_id' => $client->getKey()],
            $request->user()?->getKey(),
        );

        $pdf = (new PdfExporter)->export($dataset);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="statement-'.$client->reference.'.pdf"',
        ]);
    }
}
