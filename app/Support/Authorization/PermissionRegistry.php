<?php

declare(strict_types=1);

namespace App\Support\Authorization;

/**
 * Single source of truth for the system's permission matrix.
 *
 * - {@see subjects()} declares every protected subject and the abilities that
 *   apply to it. Permission names are "{subject}.{ability}" (e.g. "client.view").
 * - {@see specialPermissions()} lists standalone permissions that do not fit the
 *   subject/ability grid (e.g. impersonation, portal access).
 * - {@see forRole()} returns the permission names granted to each role.
 *
 * Subjects for later phases are declared now so the matrix is complete from
 * Phase 1; their policies are added by the phase that introduces them.
 */
final class PermissionRegistry
{
    public const IMPERSONATE = 'user.impersonate';

    public const PORTAL_ACCESS = 'portal.access';

    /**
     * @return array<string, array<int, Ability>>
     */
    public static function subjects(): array
    {
        $crud = [Ability::View, Ability::Create, Ability::Edit, Ability::Delete];
        $crudExport = [...$crud, Ability::Export];

        return [
            // Phase 1
            'user' => $crud,
            'role' => $crud,
            // Phase 2
            'client' => $crudExport,
            'stakeholder' => $crudExport,
            // Phase 3
            'document' => [Ability::View, Ability::Create, Ability::Edit, Ability::Delete, Ability::Approve],
            'kyc' => [Ability::View, Ability::Approve, Ability::Export],
            // Phase 4-5
            'account' => [Ability::View, Ability::Create, Ability::Edit, Ability::Export],
            'transaction' => [Ability::View, Ability::Create, Ability::Approve, Ability::Export],
            // Phase 6
            'investment_product' => $crud,
            'investment' => [Ability::View, Ability::Create, Ability::Edit, Ability::Approve, Ability::Export],
            // Phase 7
            'fee' => [Ability::View, Ability::Create, Ability::Edit],
            'profit_distribution' => [Ability::View, Ability::Create, Ability::Approve, Ability::Export],
            // Phase 9
            'report' => [Ability::View, Ability::Export],
            // Phase 11
            'setting' => [Ability::View, Ability::Edit],
            'exchange_rate' => [Ability::View, Ability::Create, Ability::Edit],
            // Phase 0/cross-cutting
            'audit_log' => [Ability::View, Ability::Export],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function specialPermissions(): array
    {
        return [
            self::IMPERSONATE,
            self::PORTAL_ACCESS,
        ];
    }

    /**
     * Every permission name in the system.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        $names = [];

        foreach (self::subjects() as $subject => $abilities) {
            foreach ($abilities as $ability) {
                $names[] = self::name($subject, $ability);
            }
        }

        return [...$names, ...self::specialPermissions()];
    }

    public static function name(string $subject, Ability $ability): string
    {
        return "{$subject}.{$ability->value}";
    }

    /**
     * Permission names granted to a given role.
     *
     * @return array<int, string>
     */
    public static function forRole(RoleName $role): array
    {
        return match ($role) {
            // Super Admin is also short-circuited by a Gate::before, but we
            // grant everything explicitly so the matrix is honest.
            RoleName::SuperAdmin => self::all(),

            RoleName::Admin => array_values(array_diff(self::all(), [self::IMPERSONATE, self::PORTAL_ACCESS])),

            RoleName::PortfolioManager => [
                self::name('client', Ability::View),
                self::name('stakeholder', Ability::View),
                self::name('account', Ability::View),
                self::name('document', Ability::View),
                ...self::subjectAll('investment_product'),
                ...self::subjectAll('investment'),
                self::name('fee', Ability::View),
                ...self::subjectAll('profit_distribution'),
                self::name('transaction', Ability::View),
                self::name('transaction', Ability::Approve),
                ...self::subjectAll('report'),
            ],

            RoleName::Accountant => [
                self::name('client', Ability::View),
                self::name('account', Ability::View),
                self::name('account', Ability::Create),
                self::name('account', Ability::Edit),
                self::name('account', Ability::Export),
                self::name('transaction', Ability::View),
                self::name('transaction', Ability::Create),
                self::name('transaction', Ability::Export),
                self::name('fee', Ability::View),
                self::name('fee', Ability::Create),
                self::name('fee', Ability::Edit),
                self::name('profit_distribution', Ability::View),
                self::name('profit_distribution', Ability::Create),
                self::name('profit_distribution', Ability::Export),
                self::name('document', Ability::View),
                ...self::subjectAll('report'),
            ],

            RoleName::RelationshipManager => [
                self::name('client', Ability::View),
                self::name('client', Ability::Create),
                self::name('client', Ability::Edit),
                self::name('client', Ability::Export),
                self::name('stakeholder', Ability::View),
                self::name('stakeholder', Ability::Create),
                self::name('stakeholder', Ability::Edit),
                self::name('stakeholder', Ability::Export),
                self::name('document', Ability::View),
                self::name('document', Ability::Create),
                self::name('kyc', Ability::View),
                self::name('account', Ability::View),
                self::name('transaction', Ability::View),
                self::name('transaction', Ability::Create),
                self::name('investment', Ability::View),
                self::name('investment', Ability::Create),
                ...self::subjectAll('report'),
            ],

            // Read-only across everything: only the view + export abilities.
            RoleName::Auditor => self::readOnlyPermissions(),

            // Portal-only.
            RoleName::Client => [self::PORTAL_ACCESS],
        };
    }

    /**
     * All abilities defined for one subject, as permission names.
     *
     * @return array<int, string>
     */
    private static function subjectAll(string $subject): array
    {
        $abilities = self::subjects()[$subject] ?? [];

        return array_map(static fn (Ability $a): string => self::name($subject, $a), $abilities);
    }

    /**
     * Every view/export permission — the Auditor's read-only grant.
     *
     * @return array<int, string>
     */
    private static function readOnlyPermissions(): array
    {
        $names = [];

        foreach (self::subjects() as $subject => $abilities) {
            foreach ($abilities as $ability) {
                if (in_array($ability, [Ability::View, Ability::Export], true)) {
                    $names[] = self::name($subject, $ability);
                }
            }
        }

        return $names;
    }
}
