<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FeeType: string implements HasLabel
{
    case Management = 'management';
    case Performance = 'performance';
    case Entry = 'entry';
    case Exit = 'exit';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return ucfirst($this->value).' fee';
    }
}
