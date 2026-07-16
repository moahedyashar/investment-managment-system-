<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RiskProfile: string implements HasColor, HasLabel
{
    case Conservative = 'conservative';
    case Moderate = 'moderate';
    case Balanced = 'balanced';
    case Aggressive = 'aggressive';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Conservative => 'success',
            self::Moderate => 'info',
            self::Balanced => 'warning',
            self::Aggressive => 'danger',
        };
    }
}
