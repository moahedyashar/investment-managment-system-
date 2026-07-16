<?php

declare(strict_types=1);

namespace App\Domain\Distributions;

/**
 * Splits an integer total across weighted buckets with no rounding leakage, via
 * the largest-remainder method: floor each share, then hand the leftover minor
 * units (one each) to the buckets with the largest fractional remainders, ties
 * broken by original order. The returned shares always sum to exactly $total.
 */
final class ProportionalAllocator
{
    /**
     * @param  array<int, int>  $weights  positive integer weights, keyed by index
     * @return array<int, int> share per index, summing to $total
     */
    public static function allocate(int $total, array $weights): array
    {
        $totalWeight = array_sum($weights);

        if ($totalWeight <= 0 || $weights === []) {
            return array_map(fn () => 0, $weights);
        }

        $shares = [];
        $remainders = [];
        $allocated = 0;

        foreach ($weights as $index => $weight) {
            $exact = $total * $weight;
            $floor = intdiv($exact, $totalWeight);
            $shares[$index] = $floor;
            $remainders[$index] = $exact % $totalWeight;
            $allocated += $floor;
        }

        $leftover = $total - $allocated;

        if ($leftover > 0) {
            // Order indices by remainder desc, then by original index asc.
            $order = array_keys($weights);
            usort($order, function (int $a, int $b) use ($remainders): int {
                return $remainders[$b] <=> $remainders[$a] ?: $a <=> $b;
            });

            foreach (array_slice($order, 0, $leftover) as $index) {
                $shares[$index]++;
            }
        }

        return $shares;
    }
}
