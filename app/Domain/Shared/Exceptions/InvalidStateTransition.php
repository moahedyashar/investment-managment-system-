<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use DomainException;

/**
 * Thrown when an Action is asked to perform a state transition that the current
 * state does not permit.
 */
class InvalidStateTransition extends DomainException
{
    public static function between(string $from, string $to): self
    {
        return new self("Cannot transition from '{$from}' to '{$to}'.");
    }
}
