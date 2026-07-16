<?php

declare(strict_types=1);

namespace App\Support\Authorization;

/**
 * The seven first-class roles in the system. Backed enum so role names are
 * referenced symbolically, never as loose strings scattered through the code.
 */
enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case PortfolioManager = 'portfolio_manager';
    case Accountant = 'accountant';
    case RelationshipManager = 'relationship_manager';
    case Auditor = 'auditor';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::PortfolioManager => 'Portfolio Manager',
            self::Accountant => 'Accountant',
            self::RelationshipManager => 'Relationship Manager',
            self::Auditor => 'Auditor',
            self::Client => 'Client / Investor',
        };
    }

    /**
     * Roles that may sign into the Filament back-office panel. The Client role
     * is portal-only.
     */
    public function isBackOffice(): bool
    {
        return $this !== self::Client;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $r): string => $r->value, self::cases());
    }

    /**
     * @return array<string, string> value => label, for select inputs.
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $role) {
            $options[$role->value] = $role->label();
        }

        return $options;
    }
}
