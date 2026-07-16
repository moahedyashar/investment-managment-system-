<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvestmentProductResource\Pages;

use App\Filament\Resources\InvestmentProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvestmentProduct extends CreateRecord
{
    protected static string $resource = InvestmentProductResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
