<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Events;

use App\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A transaction was created pending approval (maker step).
 */
final class TransactionRequested
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Transaction $transaction) {}
}
