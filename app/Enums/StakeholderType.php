<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The relationship a stakeholder has to the business or to a client — they are
 * tracked for compliance/relationship purposes and (unlike clients) do not
 * hold wallets or investments.
 */
enum StakeholderType: string implements HasLabel
{
    case Beneficiary = 'beneficiary';
    case Guarantor = 'guarantor';
    case Director = 'director';
    case AuthorizedContact = 'authorized_contact';
    case RelatedParty = 'related_party';

    public function getLabel(): string
    {
        return str($this->value)->headline()->toString();
    }
}
