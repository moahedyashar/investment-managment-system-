<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a fee is calculated on.
 */
enum FeeBasis: string implements HasLabel
{
    case Principal = 'principal';   // on the invested amount
    case Profit = 'profit';         // on realised profit
    case Flat = 'flat';             // a fixed amount, rate ignored

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
