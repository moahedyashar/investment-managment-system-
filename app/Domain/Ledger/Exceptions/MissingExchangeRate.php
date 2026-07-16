<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Exceptions;

use DomainException;

class MissingExchangeRate extends DomainException
{
    public static function for(string $base, string $quote): self
    {
        return new self("No exchange rate is available for {$base} → {$quote}.");
    }
}
