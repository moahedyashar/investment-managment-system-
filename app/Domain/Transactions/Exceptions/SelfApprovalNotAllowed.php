<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Exceptions;

use DomainException;

class SelfApprovalNotAllowed extends DomainException
{
    public static function make(): self
    {
        return new self('The initiator of a transaction may not approve or reject it.');
    }
}
