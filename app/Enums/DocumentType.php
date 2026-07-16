<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DocumentType: string implements HasLabel
{
    case IdPassport = 'id_passport';
    case ProofOfAddress = 'proof_of_address';
    case BankStatement = 'bank_statement';
    case Contract = 'contract';
    case SignedAgreement = 'signed_agreement';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::IdPassport => 'ID / Passport',
            self::ProofOfAddress => 'Proof of address',
            self::BankStatement => 'Bank statement',
            self::Contract => 'Contract',
            self::SignedAgreement => 'Signed agreement',
            self::Other => 'Other',
        };
    }

    /**
     * Document types a client must have verified to complete KYC.
     *
     * @return array<int, self>
     */
    public static function requiredForKyc(): array
    {
        return [self::IdPassport, self::ProofOfAddress];
    }
}
