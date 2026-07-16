<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InvestmentProductType: string implements HasLabel
{
    case FixedIncome = 'fixed_income';
    case Equity = 'equity';
    case PrivateDeal = 'private_deal';
    case ManagedPortfolio = 'managed_portfolio';
    case OneOffRound = 'one_off_round';

    public function getLabel(): string
    {
        return str($this->value)->headline()->toString();
    }
}
