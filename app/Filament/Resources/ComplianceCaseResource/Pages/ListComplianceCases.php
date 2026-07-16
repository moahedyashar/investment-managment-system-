<?php

declare(strict_types=1);

namespace App\Filament\Resources\ComplianceCaseResource\Pages;

use App\Filament\Resources\ComplianceCaseResource;
use Filament\Resources\Pages\ListRecords;

class ListComplianceCases extends ListRecords
{
    protected static string $resource = ComplianceCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
