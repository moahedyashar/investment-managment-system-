<?php

declare(strict_types=1);

namespace App\Domain\Investments\Exceptions;

use DomainException;

class InvestmentAmountOutOfRange extends DomainException
{
    public static function make(): self
    {
        return new self('The investment amount is outside the product\'s minimum/maximum limits.');
    }
}
