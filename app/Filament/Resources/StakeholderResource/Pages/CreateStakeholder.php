<?php

declare(strict_types=1);

namespace App\Filament\Resources\StakeholderResource\Pages;

use App\Filament\Resources\StakeholderResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStakeholder extends CreateRecord
{
    protected static string $resource = StakeholderResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
