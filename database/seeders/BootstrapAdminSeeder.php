<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\Authorization\RoleName;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the single Super Admin so a freshly migrated system can be signed
 * into and managed immediately. Idempotent: re-running never duplicates the
 * user. Assumes {@see RolePermissionSeeder} has already created the roles.
 */
class BootstrapAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('BOOTSTRAP_ADMIN_EMAIL', 'superadmin@example.com');
        $password = (string) env('BOOTSTRAP_ADMIN_PASSWORD', 'password');

        $admin = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $admin->syncRoles([RoleName::SuperAdmin->value]);
    }
}
