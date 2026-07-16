<?php

declare(strict_types=1);

namespace App\Policies;

class ExchangeRatePolicy extends BasePolicy
{
    protected string $subject = 'exchange_rate';
}
