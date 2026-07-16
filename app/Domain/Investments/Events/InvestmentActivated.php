<?php

declare(strict_types=1);

namespace App\Domain\Investments\Events;

use App\Models\Investment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class InvestmentActivated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Investment $investment) {}
}
