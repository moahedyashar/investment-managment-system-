<?php

declare(strict_types=1);

namespace App\Domain\Distributions;

use App\Domain\Distributions\Events\ProfitDistributed;
use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\DistributionStatus;
use App\Enums\InvestmentStatus;
use App\Enums\TransactionType;
use App\Models\DistributionAllocation;
use App\Models\ProfitDistribution;
use Brick\Money\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Distributes a profit pool across a product's active investments. Posts a
 * balanced `profit` transaction per investment (debit profit source; credit the
 * client wallet net, fee income, and tax payable), records the allocations and
 * marks the distribution done. Idempotent: an already-distributed pool is a
 * no-op (never double-pays).
 */
final class DistributeProfit implements Action
{
    use AsAction;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly SystemAccounts $system,
    ) {}

    public function handle(ProfitDistribution $distribution, ?int $distributedBy = null): ProfitDistribution
    {
        if ($distribution->status === DistributionStatus::Distributed) {
            return $distribution;
        }

        return DB::transaction(function () use ($distribution, $distributedBy): ProfitDistribution {
            $currency = $distribution->currency;

            $participants = $distribution->product
                ->investments()
                ->where('status', InvestmentStatus::Active->value)
                ->get();

            $lines = CalculateDistribution::run($distribution, $participants);

            $profitSource = $this->system->profitSource($currency);
            $feeIncome = $this->system->feeIncome($currency);
            $taxPayable = $this->system->taxPayable($currency);

            foreach ($lines as $line) {
                if ($line->grossMinor <= 0) {
                    continue;
                }

                $wallet = $line->investment->account;

                $entries = [Entry::debit($profitSource, Money::ofMinor($line->grossMinor, $currency))];

                if ($line->netMinor > 0) {
                    $entries[] = Entry::credit($wallet, Money::ofMinor($line->netMinor, $currency));
                }
                if ($line->feeMinor > 0) {
                    $entries[] = Entry::credit($feeIncome, Money::ofMinor($line->feeMinor, $currency));
                }
                if ($line->taxMinor > 0) {
                    $entries[] = Entry::credit($taxPayable, Money::ofMinor($line->taxMinor, $currency));
                }

                $transaction = $this->ledger->post(
                    type: TransactionType::Profit,
                    entries: $entries,
                    idempotencyKey: (string) Str::uuid(),
                    headlineAmount: Money::ofMinor($line->netMinor, $currency),
                    initiatedBy: $distributedBy,
                    description: "Profit distribution {$distribution->reference}",
                    meta: ['profit_distribution_id' => $distribution->getKey()],
                );

                $transaction->update(['account_id' => $wallet->getKey()]);

                DistributionAllocation::create([
                    'profit_distribution_id' => $distribution->getKey(),
                    'investment_id' => $line->investment->getKey(),
                    'client_id' => $line->investment->client_id,
                    'currency' => $currency,
                    'gross_share_minor' => $line->grossMinor,
                    'fee_minor' => $line->feeMinor,
                    'tax_minor' => $line->taxMinor,
                    'net_share_minor' => $line->netMinor,
                    'transaction_id' => $transaction->getKey(),
                ]);

                $line->investment->increment('realized_return_minor', $line->netMinor);
            }

            $distribution->update([
                'status' => DistributionStatus::Distributed,
                'distributed_at' => now(),
                'distributed_by' => $distributedBy,
                'idempotency_key' => (string) Str::uuid(),
            ]);

            ProfitDistributed::dispatch($distribution);

            return $distribution;
        });
    }
}
