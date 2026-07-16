<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Reports\Contracts\ReportGenerator;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\ReportType;
use App\Models\User;

/**
 * Resolves and runs a report generator, returning its dataset and recording the
 * generation in the audit trail.
 */
final class RunReport implements Action
{
    use AsAction;

    public function handle(ReportType $type, array $filters = [], ?int $userId = null): ReportDataset
    {
        /** @var ReportGenerator $generator */
        $generator = app($type->generator());

        $dataset = $generator->generate($filters);

        activity('report')
            ->causedBy($userId !== null ? User::find($userId) : auth()->user())
            ->withProperties(['type' => $type->value, 'filters' => $filters])
            ->event('generated')
            ->log("Generated report: {$type->getLabel()}");

        return $dataset;
    }
}
