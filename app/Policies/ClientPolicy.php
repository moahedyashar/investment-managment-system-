<?php

declare(strict_types=1);

namespace App\Policies;

class ClientPolicy extends PartyPolicy
{
    protected string $subject = 'client';
}
