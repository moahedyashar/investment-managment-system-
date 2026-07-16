<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TransactionStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Reversed = 'reversed';
    case Settled = 'settled';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved, self::Settled => 'success',
            self::Rejected => 'danger',
            self::Reversed => 'gray',
        };
    }

    /**
     * A transaction whose ledger lines have actually moved money.
     */
    public function hasPosted(): bool
    {
        return in_array($this, [self::Settled, self::Reversed], true);
    }
}
