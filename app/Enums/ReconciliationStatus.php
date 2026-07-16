<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReconciliationStatus: string implements HasColor, HasLabel
{
    case Unreconciled = 'unreconciled';
    case Reconciled = 'reconciled';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Unreconciled => 'warning',
            self::Reconciled => 'success',
        };
    }
}
