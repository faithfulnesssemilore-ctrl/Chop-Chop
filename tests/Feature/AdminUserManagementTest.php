<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_superadmin_can_open_the_shared_account_management_ui(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');

        $this->actingAs($superadmin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Account Management');
    }

    public function test_admin_cannot_open_superadmin_account_management_ui(): void
    {
        $admin = $this->createConfirmedMfaUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_superadmin_can_block_an_account_and_revoke_sessions(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        $target = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        DB::table('sessions')->insert([
            'id' => 'session-target',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => 'test',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($superadmin)
            ->patch(route('admin.users.status', $target), [
                'status' => User::STATUS_BLOCKED,
                'reason' => 'Repeated unauthorized access.',
            ])
            ->assertRedirect();

        $this->assertSame(User::STATUS_BLOCKED, $target->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['id' => 'session-target']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.status_changed',
            'subject_id' => $target->id,
        ]);
    }

    public function test_status_api_requires_suspension_permission(): void
    {
        $admin = $this->createConfirmedMfaUser('admin');
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->patchJson(route('api.admin.users.status', $target), [
                'status' => User::STATUS_SUSPENDED,
                'reason' => 'Security review.',
            ])
            ->assertForbidden();
    }

    public function test_superadmin_status_api_supports_suspended_blocked_and_session_logout(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        $target = User::factory()->create();

        $this->actingAs($superadmin)
            ->patchJson(route('api.admin.users.status', $target), [
                'status' => User::STATUS_SUSPENDED,
                'reason' => 'Security review.',
            ])
            ->assertOk()
            ->assertJsonPath('account_status', User::STATUS_SUSPENDED);

        DB::table('sessions')->insert([
            'id' => 'session-api-target',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => 'test',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($superadmin)
            ->deleteJson(route('api.admin.users.sessions', $target), [
                'reason' => 'Forced logout.',
            ])
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'session-api-target']);
    }

    public function test_cli_provisioning_audit_records_operator_identity(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->artisan('app:provision-admin', [
            'email' => $user->email,
            '--actor' => 'security@restaurant.test',
        ])->assertExitCode(0);

        $audit = DB::table('audit_logs')
            ->where('action', 'admin.provisioned')
            ->where('subject_id', $user->id)
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('cli', json_decode($audit->changes, true)['actor_source']);
        $this->assertSame('security@restaurant.test', json_decode($audit->changes, true)['actor_identifier']);
    }

    private function createConfirmedMfaUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $user->assignRole($role);

        return $user;
    }
}
