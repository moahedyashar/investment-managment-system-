<?php

declare(strict_types=1);

namespace App\Domain\Fees;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Models\FeeRule;
use Brick\Money\Money;

/**
 * Pure fee computation: rate-based or flat, in integer minor units.
 */
final class ComputeFee implements Action
{
    use AsAction;

    public function handle(FeeRule $rule, Money $basis): Money
    {
        return $rule->computeFor($basis);
    }
}
