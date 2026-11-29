<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates (or updates) the first admin from PORTAL_ADMIN_* in .env.
 * Safe to run in production: `php artisan db:seed --class=AdminSeeder --force`.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('portal.admin');

        if (blank($config['email']) || blank($config['password'])) {
            throw new RuntimeException('Set PORTAL_ADMIN_EMAIL and PORTAL_ADMIN_PASSWORD in .env first.');
        }

        $admin = User::query()->firstOrNew(['email' => $config['email']]);
        $admin->forceFill([
            'name' => $config['name'],
            'username' => $admin->username ?: 'admin',
            'password' => $config['password'],
            'role' => Role::Admin,
            'status' => ApprovalStatus::Approved,
            'approved_at' => now(),
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'graduation_year' => $admin->graduation_year,
            'major' => $admin->major,
        ])->save();

        $this->command?->info("Admin ready: {$admin->email}");
    }
}
