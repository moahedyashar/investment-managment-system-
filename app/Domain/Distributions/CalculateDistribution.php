<?php

declare(strict_types=1);

namespace App\Domain\Distributions;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Models\Investment;
use App\Models\ProfitDistribution;
use Illuminate\Support\Collection;

/**
 * Pure calculation: splits the distribution's gross profit across the
 * participating investments proportionally to their funded amount (no rounding
 * leakage), then applies the performance fee and tax withholding per share.
 *
 * Per line: gross === fee + tax + net. Sum of gross === the pool exactly.
 */
final class CalculateDistribution implements Action
{
    use AsAction;

    /**
     * @param  Collection<int, Investment>  $participants
     * @return array<int, DistributionLine>
     */
    public function handle(ProfitDistribution $distribution, Collection $participants): array
    {
        $participants = $participants->values();

        $weights = $participants->map(fn (Investment $i): int => (int) $i->funded_minor)->all();
        $grossShares = ProportionalAllocator::allocate((int) $distribution->gross_profit_minor, $weights);

        $performanceFeeBps = (int) $distribution->performance_fee_bps;
        $taxBps = (int) $distribution->tax_withholding_bps;

        $lines = [];

        foreach ($participants as $index => $investment) {
            $gross = $grossShares[$index];
            $fee = intdiv($gross * $performanceFeeBps, 10_000);
            $tax = intdiv(($gross - $fee) * $taxBps, 10_000);
            $net = $gross - $fee - $tax;

            $lines[] = new DistributionLine(
                investment: $investment,
                grossMinor: $gross,
                feeMinor: $fee,
                taxMinor: $tax,
                netMinor: $net,
            );
        }

        return $lines;
    }
}
