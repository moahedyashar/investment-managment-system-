<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProfitDistributionResource\Pages;

use App\Filament\Resources\ProfitDistributionResource;
use Brick\Money\Money;
use Filament\Resources\Pages\CreateRecord;

class CreateProfitDistribution extends CreateRecord
{
    protected static string $resource = ProfitDistributionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $currency = $data['currency'] ?? config('ims.base_currency');
        $money = Money::of((string) ($data['gross_profit'] ?? '0'), $currency);

        unset($data['gross_profit']);
        $data['gross_profit_minor'] = $money->getMinorAmount()->toInt();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
