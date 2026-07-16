<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TransactionType: string implements HasColor, HasLabel
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case Transfer = 'transfer';
    case Fee = 'fee';
    case Profit = 'profit';
    case Loss = 'loss';
    case Adjustment = 'adjustment';
    case Reversal = 'reversal';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Deposit, self::Profit => 'success',
            self::Withdrawal, self::Loss => 'danger',
            self::Transfer => 'info',
            self::Fee => 'warning',
            self::Adjustment, self::Reversal => 'gray',
        };
    }
}
