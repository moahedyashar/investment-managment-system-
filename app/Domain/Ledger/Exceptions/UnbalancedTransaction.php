<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Exceptions;

use DomainException;

class UnbalancedTransaction extends DomainException
{
    public static function make(): self
    {
        return new self('A transaction\'s ledger lines must net to zero per currency.');
    }

    public static function empty(): self
    {
        return new self('A transaction must have at least two ledger lines.');
    }
}
