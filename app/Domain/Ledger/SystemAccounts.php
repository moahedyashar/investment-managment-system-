<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

use App\Enums\AccountPurpose;
use App\Enums\AccountStatus;
use App\Models\Account;

/**
 * Resolves (creating on demand) the internal contra accounts that provide the
 * second leg of deposits, withdrawals, fees and adjustments. One per currency.
 */
final class SystemAccounts
{
    public function for(AccountPurpose $purpose, string $currency): Account
    {
        return Account::query()->firstOrCreate(
            [
                'purpose' => $purpose->value,
                'currency' => $currency,
                'owner_type' => null,
                'owner_id' => null,
            ],
            [
                'reference' => 'SYS-'.strtoupper($purpose->value).'-'.$currency,
                'name' => $purpose->getLabel().' ('.$currency.')',
                // System contra accounts are not subject to the client
                // negative-balance rule.
                'allow_negative' => true,
                'status' => AccountStatus::Active->value,
            ],
        );
    }

    public function externalClearing(string $currency): Account
    {
        return $this->for(AccountPurpose::ExternalClearing, $currency);
    }

    public function feeIncome(string $currency): Account
    {
        return $this->for(AccountPurpose::FeeIncome, $currency);
    }

    public function holding(string $currency): Account
    {
        return $this->for(AccountPurpose::Holding, $currency);
    }

    public function suspense(string $currency): Account
    {
        return $this->for(AccountPurpose::Suspense, $currency);
    }

    public function profitSource(string $currency): Account
    {
        return $this->for(AccountPurpose::ProfitSource, $currency);
    }

    public function taxPayable(string $currency): Account
    {
        return $this->for(AccountPurpose::TaxPayable, $currency);
    }

    public function fxPosition(string $currency): Account
    {
        return $this->for(AccountPurpose::FxPosition, $currency);
    }
}
