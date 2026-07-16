<?php

declare(strict_types=1);

namespace App\Filament\Resources\InvestmentProductResource\Pages;

use App\Filament\Resources\InvestmentProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInvestmentProduct extends EditRecord
{
    protected static string $resource = InvestmentProductResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
