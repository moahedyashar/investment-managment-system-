<?php

declare(strict_types=1);

namespace App\Policies;

class ProfitDistributionPolicy extends BasePolicy
{
    protected string $subject = 'profit_distribution';
}
