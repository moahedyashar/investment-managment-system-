<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Exceptions;

use App\Models\Account;
use DomainException;

class InsufficientFunds extends DomainException
{
    public static function for(Account $account): self
    {
        return new self("Account {$account->reference} has insufficient funds and does not allow a negative balance.");
    }
}
