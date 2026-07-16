<?php

declare(strict_types=1);

namespace App\Filament\Resources\StakeholderResource\Pages;

use App\Filament\Resources\StakeholderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStakeholder extends EditRecord
{
    protected static string $resource = StakeholderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
