<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\Authorization\RoleName;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * One demo account per non-super role so every permission path can be exercised
 * (manually and in tests). Idempotent. Phase 12 expands the dataset with the
 * domain entities these users will operate on.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['email' => 'admin@example.com', 'name' => 'Avery Admin', 'role' => RoleName::Admin],
            ['email' => 'portfolio@example.com', 'name' => 'Priya Portfolio', 'role' => RoleName::PortfolioManager],
            ['email' => 'accountant@example.com', 'name' => 'Akio Accountant', 'role' => RoleName::Accountant],
            ['email' => 'rm@example.com', 'name' => 'Robin Relations', 'role' => RoleName::RelationshipManager],
            ['email' => 'auditor@example.com', 'name' => 'Ada Auditor', 'role' => RoleName::Auditor],
            ['email' => 'client@example.com', 'name' => 'Casey Client', 'role' => RoleName::Client],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ],
            );

            $user->syncRoles([$account['role']->value]);
        }
    }
}
