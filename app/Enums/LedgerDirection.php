<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Double-entry direction. Convention (bank-statement style): a CREDIT increases
 * an account's balance (money in), a DEBIT decreases it (money out).
 */
enum LedgerDirection: string
{
    case Debit = 'debit';
    case Credit = 'credit';

    public function opposite(): self
    {
        return $this === self::Debit ? self::Credit : self::Debit;
    }

    /**
     * The signed effect of this direction on an account balance, in +/-1.
     */
    public function balanceSign(): int
    {
        return $this === self::Credit ? 1 : -1;
    }
}
