<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DistributionStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Distributed = 'distributed';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Distributed => 'success',
        };
    }
}
