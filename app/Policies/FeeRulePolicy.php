<?php

declare(strict_types=1);

namespace App\Policies;

class FeeRulePolicy extends BasePolicy
{
    protected string $subject = 'fee';
}
