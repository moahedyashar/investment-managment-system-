<?php

declare(strict_types=1);

namespace App\Policies;

class StakeholderPolicy extends PartyPolicy
{
    protected string $subject = 'stakeholder';
}
