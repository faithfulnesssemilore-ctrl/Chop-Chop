<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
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

    public function test_superadmin_can_filter_structured_audit_logs(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        $subject = User::factory()->create();
        AuditLog::query()->create([
            'user_id' => $superadmin->id,
            'actor_id' => $superadmin->id,
            'action' => 'user.role_changed',
            'subject_type' => User::class,
            'subject_id' => $subject->id,
            'reason' => 'Quarterly access review.',
            'before_values' => ['roles' => ['admin']],
            'after_values' => ['roles' => ['customer']],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Audit viewer test',
        ]);

        $this->actingAsRecentlyConfirmed($superadmin)
            ->get(route('admin.audit-logs.index', ['search' => 'Quarterly access review.']))
            ->assertOk()
            ->assertSee('Audit logs')
            ->assertSee('Quarterly access review.')
            ->assertSee('user.role_changed')
            ->assertSee('admin')
            ->assertSee('customer');
    }

    public function test_admin_cannot_view_audit_logs(): void
    {
        $admin = $this->createConfirmedMfaUser('admin');

        $this->actingAsRecentlyConfirmed($admin)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_superadmin_can_view_security_events_but_admin_cannot(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        DB::table('security_events')->insert([
            'user_id' => $superadmin->id,
            'event' => 'user.role_changed',
            'type' => 'admin_action',
            'ip_address' => '127.0.0.1',
            'meta' => json_encode(['reason' => 'Quarterly access review.']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAsRecentlyConfirmed($superadmin)
            ->get(route('admin.security-events.index', ['search' => 'Quarterly access review.']))
            ->assertOk()
            ->assertSee('Security events')
            ->assertSee('user.role_changed')
            ->assertSee('Quarterly access review.');

        $admin = $this->createConfirmedMfaUser('admin');
        $this->actingAsRecentlyConfirmed($admin)
            ->get(route('admin.security-events.index'))
            ->assertForbidden();
    }

    public function test_failed_admin_login_is_recorded_without_credentials(): void
    {
        $admin = $this->createConfirmedMfaUser('admin');

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $event = DB::table('security_events')
            ->where('event', 'admin.login_failed')
            ->where('user_id', $admin->id)
            ->first();

        $this->assertNotNull($event);
        $this->assertSame('authentication', $event->type);
        $metadata = json_decode($event->meta, true);
        $this->assertSame('invalid_credentials', $metadata['reason']);
        $this->assertArrayNotHasKey('password', $metadata);
    }

    public function test_admin_cannot_open_superadmin_account_management_ui(): void
    {
        $admin = $this->createConfirmedMfaUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_superadmin_role_change_requires_a_reason(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        $target = User::factory()->create();
        $target->assignRole('admin');

        $this->actingAsRecentlyConfirmed($superadmin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role', $target), ['role' => 'customer'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('reason');

        $this->assertTrue($target->fresh()->hasRole('admin'));
    }

    public function test_superadmin_role_change_requires_recent_password_confirmation(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        $target = User::factory()->create();
        $target->assignRole('admin');

        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $target), [
                'role' => 'customer',
                'reason' => 'Access review.',
            ])
            ->assertRedirect(route('password.confirm'));

        $this->assertTrue($target->fresh()->hasRole('admin'));
    }

    public function test_superadmin_role_change_records_structured_audit_context(): void
    {
        $superadmin = $this->createConfirmedMfaUser('super_admin');
        $target = User::factory()->create();
        $target->assignRole('admin');

        $this->withHeaders(['User-Agent' => 'Admin audit test'])
            ->actingAsRecentlyConfirmed($superadmin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role', $target), [
                'role' => 'customer',
                'reason' => 'Access review.',
            ])
            ->assertRedirect(route('admin.users.index'));

        $audit = DB::table('audit_logs')->where('action', 'user.role_changed')->first();

        $this->assertNotNull($audit);
        $this->assertSame($superadmin->id, $audit->user_id);
        $this->assertSame('Access review.', $audit->reason);
        $this->assertSame('127.0.0.1', $audit->ip_address);
        $this->assertSame('Admin audit test', $audit->user_agent);
        $this->assertSame(['roles' => ['admin']], json_decode($audit->before_values, true));
        $this->assertSame(['roles' => ['customer']], json_decode($audit->after_values, true));
    }

    public function test_last_active_superadmin_cannot_be_demoted_if_other_superadmins_are_suspended(): void
    {
        $actor = $this->createConfirmedMfaUser('admin');
        $actor->givePermissionTo('manage_roles');
        $lastActiveSuperadmin = $this->createConfirmedMfaUser('super_admin');
        $suspendedSuperadmin = User::factory()->create(['status' => User::STATUS_SUSPENDED]);
        $suspendedSuperadmin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $suspendedSuperadmin->assignRole('super_admin');

        $this->actingAsRecentlyConfirmed($actor)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role', $lastActiveSuperadmin), [
                'role' => 'admin',
                'reason' => 'Role review.',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('role');

        $this->assertTrue($lastActiveSuperadmin->fresh()->hasRole('super_admin'));
    }

    public function test_admin_api_requires_confirmed_mfa(): void
    {
        $superadmin = User::factory()->create();
        $superadmin->assignRole('super_admin');
        $target = User::factory()->create();

        $this->actingAs($superadmin)
            ->patchJson(route('api.admin.users.status', $target), [
                'status' => User::STATUS_SUSPENDED,
            ])
            ->assertRedirect(route('account.security'));
    }

    public function test_admin_api_requires_verified_email(): void
    {
        $superadmin = User::factory()->unverified()->create();
        $superadmin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $superadmin->assignRole('super_admin');
        $target = User::factory()->create();

        $this->actingAs($superadmin)
            ->patchJson(route('api.admin.users.status', $target), [
                'status' => User::STATUS_SUSPENDED,
            ])
            ->assertForbidden();
    }

    public function test_inactive_superadmin_cannot_use_admin_api(): void
    {
        $superadmin = User::factory()->create(['status' => User::STATUS_SUSPENDED]);
        $superadmin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $superadmin->assignRole('super_admin');
        $target = User::factory()->create();

        $this->actingAs($superadmin)
            ->patchJson(route('api.admin.users.status', $target), [
                'status' => User::STATUS_SUSPENDED,
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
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

        $this->actingAsRecentlyConfirmed($superadmin)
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
        $this->assertDatabaseHas('security_events', [
            'user_id' => $superadmin->id,
            'event' => 'user.status_changed',
            'type' => 'admin_action',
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

        $this->actingAsRecentlyConfirmed($superadmin)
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

        $this->actingAsRecentlyConfirmed($superadmin)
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
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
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
        $this->assertSame(['roles' => []], json_decode($audit->before_values, true));
        $this->assertSame(['roles' => ['admin']], json_decode($audit->after_values, true));
        $securityEvent = DB::table('security_events')->where('event', 'admin.provisioned')->first();
        $this->assertNotNull($securityEvent);
        $this->assertSame('security@restaurant.test', json_decode($securityEvent->meta, true)['changes']['actor_identifier']);
        $this->assertDatabaseHas('security_events', [
            'event' => 'admin.provisioned',
            'type' => 'admin_action',
        ]);
    }

    private function createConfirmedMfaUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $user->assignRole($role);

        return $user;
    }

    private function actingAsRecentlyConfirmed(User $user): static
    {
        return $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => now()->timestamp]);
    }
}
