<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IamFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_roles_are_available(): void
    {
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RoleSeeder'])->assertOk();

        $this->assertDatabaseHas('roles', ['name' => 'super_admin']);
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('roles', ['name' => 'agent']);
        $this->assertDatabaseHas('roles', ['name' => 'customer']);
    }

    public function test_user_can_be_assigned_customer_role(): void
    {
        $this->artisan('db:seed', ['--class' => RoleSeeder::class])->assertOk();

        $user = User::factory()->create();

        $user->assignRole('customer');

        $this->assertTrue($user->fresh()->hasRole('customer'));
    }

    public function test_google_oauth_redirect_route_exists(): void
    {
        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect();
    }

    public function test_admin_without_confirmed_mfa_is_redirected_to_security_setup(): void
    {
        $this->artisan('db:seed', ['--class' => RoleSeeder::class])->assertOk();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('account.security'))
            ->assertSessionHasErrors('two_factor');
    }

    public function test_admin_with_confirmed_mfa_can_access_the_admin_panel(): void
    {
        $this->artisan('db:seed', ['--class' => RoleSeeder::class])->assertOk();

        $admin = User::factory()->create();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_trusted_admin_provisioning_requires_confirmed_mfa(): void
    {
        $this->artisan('db:seed', ['--class' => RoleSeeder::class])->assertOk();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->artisan('app:provision-admin', ['email' => $user->email])
            ->expectsOutputToContain('enable and confirm MFA')
            ->assertExitCode(1);

        $this->assertFalse($user->fresh()->hasRole('admin'));
    }

    public function test_suspended_user_cannot_authenticate_through_the_api(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123!',
            'status' => User::STATUS_SUSPENDED,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_authenticate_through_fortify(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123!',
            'status' => User::STATUS_SUSPENDED,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_email_verification_accepts_a_valid_otp_and_rejects_a_wrong_otp(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $code = '123456';

        Cache::put('email-verification-otp:'.$user->id, [
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));

        $this->actingAs($user)
            ->post(route('email-verification.verify-code'), ['code' => '654321'])
            ->assertSessionHasErrors('code');

        $this->assertNull($user->fresh()->email_verified_at);

        $this->actingAs($user)
            ->post(route('email-verification.verify-code'), ['code' => $code])
            ->assertRedirect('/');

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertFalse(Cache::has('email-verification-otp:'.$user->id));
    }
}
