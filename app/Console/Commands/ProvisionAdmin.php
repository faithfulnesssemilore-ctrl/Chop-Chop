<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

#[Signature('app:provision-admin {email : Email address of the existing verified account} {--actor= : Human-readable operator identifier}')]
#[Description('Grant the admin role to an existing verified active account')]
class ProvisionAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AuditLogService $audit): int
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

        if ($user->hasRole('super_admin')) {
            $this->components->error('A super_admin account cannot be changed through this command.');

            return self::FAILURE;
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            $this->components->error('The account must enable and confirm MFA before it can be provisioned as admin.');

            return self::FAILURE;
        }

        if (! Role::query()->where('name', 'admin')->where('guard_name', 'web')->exists()) {
            $this->components->error('IAM roles are not seeded. Run the role seeder before provisioning.');

            return self::FAILURE;
        }

        $actorIdentifier = $this->option('actor') ?: (getenv('SUDO_USER') ?: getenv('USER') ?: 'unknown');
        DB::transaction(function () use ($user, $audit, $actorIdentifier): void {
            $beforeRoles = $user->getRoleNames()->sort()->values()->all();
            $user->syncRoles('admin');
            $audit->record(
                null,
                'admin.provisioned',
                $user,
                'Provisioned through the approved CLI workflow.',
                ['roles' => $beforeRoles],
                ['roles' => ['admin']],
                null,
                [
                    'actor_source' => 'cli',
                    'actor_identifier' => $actorIdentifier,
                    'role' => 'admin',
                ],
            );
        });

        $this->components->info('The account has been provisioned as admin.');

        return self::SUCCESS;
    }
}
