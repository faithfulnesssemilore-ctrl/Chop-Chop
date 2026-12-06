<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed local demo users for each application role.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $password = config('app.demo_account_password');

        if (! is_string($password) || strlen($password) < 12) {
            $this->command?->warn('Set DEMO_ACCOUNT_PASSWORD to a unique password of at least 12 characters to seed demo accounts.');

            return;
        }

        $accounts = [
            'super_admin' => ['Demo Super Admin', 'demo.super_admin@example.test'],
            'admin' => ['Demo Admin', 'demo.admin@example.test'],
            'agent' => ['Demo Agent', 'demo.agent@example.test'],
            'customer' => ['Demo Customer', 'demo.customer@example.test'],
        ];

        foreach ($accounts as $roleName => [$name, $email]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $password,
                ],
            );

            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->syncRoles($roleName);
            $user->syncPermissions([]);
        }
    }
}
