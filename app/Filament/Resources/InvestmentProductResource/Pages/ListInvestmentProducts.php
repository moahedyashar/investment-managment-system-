<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvestmentProductResource\Pages;

use App\Filament\Resources\InvestmentProductResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInvestmentProducts extends ListRecords
{
    protected static string $resource = InvestmentProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
