<?php

declare(strict_types=1);

namespace App\Domain\Ledger;

use App\Enums\LedgerDirection;
use App\Models\Account;
use Brick\Money\Money;

/**
 * One leg of a posting: which account, which direction, how much. Immutable.
 */
final readonly class Entry
{
    public function __construct(
        public Account $account,
        public LedgerDirection $direction,
        public Money $amount,
    ) {}

    public static function debit(Account $account, Money $amount): self
    {
        return new self($account, LedgerDirection::Debit, $amount);
    }

    public static function credit(Account $account, Money $amount): self
    {
        return new self($account, LedgerDirection::Credit, $amount);
    }

    public function signedMinor(): int
    {
        return $this->direction->balanceSign() * $this->amount->getMinorAmount()->toInt();
    }
}
