<?php

declare(strict_types=1);

namespace App\Policies;

class AccountPolicy extends BasePolicy
{
    protected string $subject = 'account';
}
