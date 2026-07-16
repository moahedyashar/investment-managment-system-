<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProfitDistributionResource\Pages;

use App\Filament\Resources\ProfitDistributionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProfitDistributions extends ListRecords
{
    protected static string $resource = ProfitDistributionResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
