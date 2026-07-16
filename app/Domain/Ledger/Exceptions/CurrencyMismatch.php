<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Exceptions;

use DomainException;

class CurrencyMismatch extends DomainException
{
    public static function make(string $expected, string $actual): self
    {
        return new self("Currency mismatch: expected {$expected}, got {$actual}.");
    }
}
