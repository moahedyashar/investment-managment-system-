<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Events;

use App\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TransactionReversed
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  Transaction  $reversal  the compensating transaction
     * @param  Transaction  $original  the transaction that was reversed
     */
    public function __construct(
        public readonly Transaction $reversal,
        public readonly Transaction $original,
    ) {}
}
