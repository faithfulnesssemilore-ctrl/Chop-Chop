<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

#[Signature('app:provision-super-admin {email : Email address of the existing verified account} {--actor= : Human-readable operator identifier}')]
#[Description('Grant the super_admin role to an existing verified active account')]
class ProvisionSuperAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->components->error('No account exists for that email address.');

            return self::FAILURE;
        }

        if (! $user->hasVerifiedEmail() || $user->status !== User::STATUS_ACTIVE) {
            $this->components->error('The account must be active and have a verified email address.');

            return self::FAILURE;
        }

        if ($user->two_factor_confirmed_at === null) {
            $this->components->error('The account must enable and confirm MFA before it can be provisioned as super_admin.');

            return self::FAILURE;
        }

        if (! Role::query()->where('name', 'super_admin')->where('guard_name', 'web')->exists()) {
            $this->components->error('IAM roles are not seeded. Run the role seeder before provisioning.');

            return self::FAILURE;
        }

        $user->syncRoles('super_admin');

        DB::table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'super_admin.provisioned',
            'subject_type' => $user::class,
            'subject_id' => $user->id,
            'changes' => json_encode([
                'actor_source' => 'cli',
                'actor_identifier' => $this->option('actor') ?: (getenv('SUDO_USER') ?: getenv('USER') ?: 'unknown'),
                'role' => 'super_admin',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->components->info('The account has been provisioned as super_admin.');

        return self::SUCCESS;
    }
}
