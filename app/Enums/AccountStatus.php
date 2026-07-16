<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AccountStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Frozen = 'frozen';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Frozen => 'warning',
            self::Closed => 'gray',
        };
    }

    /**
     * Whether money may move on an account in this state.
     */
    public function isOperational(): bool
    {
        return $this === self::Active;
    }
}
