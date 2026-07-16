<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What an account is for. Client wallets are owned by a party; the others are
 * internal "system" accounts (no owner) that provide the contra side of
 * double-entry postings.
 */
enum AccountPurpose: string implements HasLabel
{
    case ClientWallet = 'client_wallet';
    case ExternalClearing = 'external_clearing';
    case FeeIncome = 'fee_income';
    case Holding = 'holding';
    case Suspense = 'suspense';
    case ProfitSource = 'profit_source';
    case TaxPayable = 'tax_payable';
    case FxPosition = 'fx_position';

    public function getLabel(): string
    {
        return str($this->value)->headline()->toString();
    }

    public function isSystem(): bool
    {
        return $this !== self::ClientWallet;
    }
}
