<?php

declare(strict_types=1);

namespace App\Policies;

class InvestmentPolicy extends BasePolicy
{
    protected string $subject = 'investment';
}
