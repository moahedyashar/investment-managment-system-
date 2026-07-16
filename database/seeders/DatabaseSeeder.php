<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Order matters: roles/permissions must exist before users are assigned to
     * them. Each phase appends its own seeder here.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            BootstrapAdminSeeder::class,
            DemoUsersSeeder::class,
            PartySeeder::class,
            LedgerSeeder::class,
            InvestmentSeeder::class,
            SnapshotSeeder::class,
            ExchangeRateSeeder::class,
        ]);
    }
}
