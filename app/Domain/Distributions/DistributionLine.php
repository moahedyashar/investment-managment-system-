<?php

declare(strict_types=1);

namespace App\Domain\Distributions;

use App\Models\Investment;

/**
 * One investment's computed slice of a distribution, in minor units.
 * Invariant: grossMinor === feeMinor + taxMinor + netMinor.
 */
final readonly class DistributionLine
{
    public function __construct(
        public Investment $investment,
        public int $grossMinor,
        public int $feeMinor,
        public int $taxMinor,
        public int $netMinor,
    ) {}
}
