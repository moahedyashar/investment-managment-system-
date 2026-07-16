<?php

declare(strict_types=1);

namespace App\Domain\Distributions\Events;

use App\Models\ProfitDistribution;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ProfitDistributed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly ProfitDistribution $distribution) {}
}
