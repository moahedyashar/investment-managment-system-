<?php

declare(strict_types=1);

namespace App\Policies;

class InvestmentProductPolicy extends BasePolicy
{
    protected string $subject = 'investment_product';
}
