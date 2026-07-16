<?php

declare(strict_types=1);

namespace App\Filament\Resources\StakeholderResource\Pages;

use App\Filament\Resources\StakeholderResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewStakeholder extends ViewRecord
{
    protected static string $resource = StakeholderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
