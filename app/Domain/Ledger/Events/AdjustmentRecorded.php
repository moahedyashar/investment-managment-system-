<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Events;

use App\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AdjustmentRecorded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Transaction $transaction) {}
}
