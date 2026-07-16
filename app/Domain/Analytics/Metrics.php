<?php

declare(strict_types=1);

namespace App\Domain\Analytics;

use App\Enums\AccountPurpose;
use App\Enums\InvestmentStatus;
use App\Enums\KycStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Client;
use App\Models\ComplianceCase;
use App\Models\DistributionAllocation;
use App\Models\Investment;
use App\Models\Transaction;
use Brick\Money\Money;

/**
 * Read-side analytics computed from the ledger and investment records. All
 * money figures are returned as Money (minor units); nothing here moves money.
 */
final class Metrics
{
    public function currency(): string
    {
        return (string) config('ims.base_currency');
    }

    /**
     * Assets under management: client wallet balances + funded active investments.
     */
    public function aum(?string $currency = null): Money
    {
        $currency ??= $this->currency();

        $wallets = (int) Account::query()
            ->where('purpose', AccountPurpose::ClientWallet->value)
            ->where('accounts.currency', $currency)
            ->join('balance_snapshots', 'balance_snapshots.account_id', '=', 'accounts.id')
            ->sum('balance_snapshots.balance_minor');

        $invested = (int) Investment::query()
            ->where('status', InvestmentStatus::Active->value)
            ->where('currency', $currency)
            ->sum('funded_minor');

        return Money::ofMinor($wallets + $invested, $currency);
    }

    public function totalClients(): int
    {
        return Client::query()->count();
    }

    public function activeInvestments(): int
    {
        return Investment::query()->where('status', InvestmentStatus::Active->value)->count();
    }

    public function totalDeposits(?string $currency = null): Money
    {
        return $this->settledSum(TransactionType::Deposit, $currency);
    }

    public function totalWithdrawals(?string $currency = null): Money
    {
        return $this->settledSum(TransactionType::Withdrawal, $currency);
    }

    public function netInflows(?string $currency = null): Money
    {
        $currency ??= $this->currency();

        return $this->totalDeposits($currency)->minus($this->totalWithdrawals($currency));
    }

    public function feesCollected(?string $currency = null): Money
    {
        return $this->settledSum(TransactionType::Fee, $currency);
    }

    public function profitsDistributed(?string $currency = null): Money
    {
        $currency ??= $this->currency();

        $minor = (int) DistributionAllocation::query()
            ->where('currency', $currency)
            ->sum('net_share_minor');

        return Money::ofMinor($minor, $currency);
    }

    public function pendingApprovals(): int
    {
        return Transaction::query()->where('status', TransactionStatus::Pending->value)->count()
            + Investment::query()->where('status', InvestmentStatus::PendingApproval->value)->count();
    }

    public function overdueKyc(): int
    {
        return ComplianceCase::query()
            ->whereIn('status', [KycStatus::Pending->value, KycStatus::InReview->value])
            ->count();
    }

    public function upcomingMaturities(int $days = 30): int
    {
        return Investment::query()
            ->where('status', InvestmentStatus::Active->value)
            ->whereNotNull('maturity_date')
            ->whereBetween('maturity_date', [today(), today()->addDays($days)])
            ->count();
    }

    private function settledSum(TransactionType $type, ?string $currency): Money
    {
        $currency ??= $this->currency();

        $minor = (int) Transaction::query()
            ->where('type', $type->value)
            ->where('status', TransactionStatus::Settled->value)
            ->where('currency', $currency)
            ->sum('amount_minor');

        return Money::ofMinor($minor, $currency);
    }
}
