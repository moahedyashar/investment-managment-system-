<?php

declare(strict_types=1);

namespace App\Support\Authorization;

/**
 * The standard set of abilities a permission can grant on a subject.
 * Domain-specific verbs map onto these: "verify" and "reverse" are modelled as
 * {@see Ability::Approve}; impersonation is a dedicated permission.
 */
enum Ability: string
{
    case View = 'view';
    case Create = 'create';
    case Edit = 'edit';
    case Approve = 'approve';
    case Export = 'export';
    case Delete = 'delete';
}
