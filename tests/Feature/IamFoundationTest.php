<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Notifications\CampaignAnnouncement;
use App\Notifications\EmailVerificationOtp;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleOAuthUser;
use Spatie\Permission\Models\Role;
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

    public function test_registration_sends_email_verification_otp_immediately(): void
    {
        Notification::fake();
        $this->seed(RoleSeeder::class);

        $this->post(route('register'), [
            'name' => 'Ada Customer',
            'email' => 'ada.registration@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])
            ->assertRedirect();

        $user = User::query()->where('email', 'ada.registration@example.test')->firstOrFail();
        Notification::assertSentTo($user, EmailVerificationOtp::class);
        $this->assertTrue(Cache::has('email-verification-otp:'.$user->id));
    }

    public function test_google_oauth_redirect_route_exists(): void
    {
        $response = $this->get('/auth/google/redirect');

        $response->assertRedirect();
    }

    public function test_google_sign_in_does_not_automatically_link_an_existing_password_account(): void
    {
        $user = User::factory()->create(['email' => 'customer@example.com']);
        $googleUser = GoogleOAuthUser::fake([
            'id' => 'google-subject-1',
            'email' => $user->email,
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('user_identities', [
            'provider' => 'google',
            'provider_subject' => 'google-subject-1',
        ]);
    }

    public function test_google_sign_in_attaches_the_guest_cart_to_the_new_customer(): void
    {
        $this->seed(RoleSeeder::class);
        $product = Product::factory()->create();
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $cart = Cart::query()->firstOrFail();

        $googleUser = GoogleOAuthUser::fake([
            'id' => 'google-subject-cart',
            'email' => 'google.cart@example.test',
            'name' => 'Google Cart Customer',
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->withCookie(config('session.cookie'), $cart->session_id)
            ->get(route('google.callback'))
            ->assertRedirect('/');

        $user = User::query()->where('email', 'google.cart@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, $cart->fresh()->user_id);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_authenticated_user_can_link_a_verified_google_identity_for_their_email(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'email_verified_at' => now(),
        ]);
        $googleUser = GoogleOAuthUser::fake([
            'id' => 'google-subject-2',
            'email' => $user->email,
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('account.security.google.callback'))
            ->assertRedirect(route('account.security'))
            ->assertSessionHas('status', 'Google account linked successfully.');

        $this->assertDatabaseHas('user_identities', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_subject' => 'google-subject-2',
            'provider_email' => $user->email,
            'provider_email_verified' => true,
        ]);
    }

    public function test_google_link_requires_recent_password_confirmation(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('account.security.google.redirect'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_account_security_page_offers_google_link_for_an_unlinked_user(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('account.security'))
            ->assertOk()
            ->assertSee('Connected accounts')
            ->assertSee('Link Google account')
            ->assertSee(route('account.security.google.redirect'));
    }

    public function test_google_link_rejects_an_unmatching_provider_email(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'email_verified_at' => now(),
        ]);
        $googleUser = GoogleOAuthUser::fake([
            'id' => 'google-subject-3',
            'email' => 'different@example.com',
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('account.security.google.callback'))
            ->assertRedirect(route('account.security'))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseCount('user_identities', 0);
    }

    public function test_google_link_rejects_an_identity_owned_by_another_user(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'email_verified_at' => now(),
        ]);
        $identityOwner = User::factory()->create();
        $identityOwner->userIdentities()->create([
            'provider' => 'google',
            'provider_subject' => 'google-subject-4',
            'provider_email' => $user->email,
            'provider_email_verified' => true,
        ]);
        $googleUser = GoogleOAuthUser::fake([
            'id' => 'google-subject-4',
            'email' => $user->email,
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('account.security.google.callback'))
            ->assertRedirect(route('account.security'))
            ->assertSessionHasErrors('google');

        $this->assertDatabaseHas('user_identities', [
            'user_id' => $identityOwner->id,
            'provider' => 'google',
            'provider_subject' => 'google-subject-4',
        ]);
    }

    public function test_admin_login_page_is_separate_and_has_no_registration_or_google_login(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Staff sign in')
            ->assertSee('Multi-factor authentication is required')
            ->assertDontSee('Create an account')
            ->assertDontSee('Continue with Google');
    }

    public function test_customer_login_page_does_not_expose_the_staff_login_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Staff sign in')
            ->assertDontSee(route('admin.login'));
    }

    public function test_customer_notification_center_marks_only_owned_notifications_as_read(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');
        $otherCustomer = User::factory()->create(['email_verified_at' => now()]);
        $otherCustomer->assignRole('customer');

        $customer->notify(new CampaignAnnouncement('Weekend Sale', 'Save on selected meals.', '/products'));
        $notification = $customer->notifications()->firstOrFail();

        $this->actingAs($otherCustomer)
            ->post(route('account.notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($customer)
            ->get(route('account.notifications.index'))
            ->assertOk()
            ->assertSee('Weekend Sale')
            ->assertSee('Save on selected meals.');

        $this->actingAs($customer)
            ->post(route('account.notifications.read', $notification))
            ->assertRedirect('/products');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_customer_notification_redirect_rejects_external_destinations(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');
        $customer->notify(new CampaignAnnouncement('Unsafe link', 'Check this message.', '//outside.example/path'));
        $notification = $customer->notifications()->firstOrFail();

        $this->actingAs($customer)
            ->post(route('account.notifications.read', $notification))
            ->assertRedirect(route('account.notifications.index'));
    }

    public function test_super_admin_can_send_customer_announcements(): void
    {
        $this->seed(RoleSeeder::class);
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->forceFill([
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $superAdmin->assignRole('super_admin');
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        Notification::fake();

        $this->actingAs($superAdmin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('Send announcement');

        $this->post(route('admin.notifications.store'), [
            'audience' => 'customers',
            'title' => 'Weekend offer',
            'message' => 'Save on selected meals.',
        ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Announcement sent to 1 users.');

        Notification::assertSentTo($customer, CampaignAnnouncement::class);
    }

    public function test_customer_cannot_send_admin_announcements(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->post(route('admin.notifications.store'), [
                'audience' => 'all',
                'title' => 'Not allowed',
                'message' => 'Only authorized staff may send this.',
            ])
            ->assertForbidden();
    }

    public function test_register_page_offers_google_sign_up(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Sign up with Google')
            ->assertSee(route('google.redirect'));
    }

    public function test_guest_visiting_admin_dashboard_is_redirected_to_staff_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_customer_credentials_are_rejected_from_admin_login(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['password' => 'Password123!']);
        $customer->assignRole('customer');
        $this->get(route('admin.login'));

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'Password123!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_privileged_users_signing_in_from_admin_login_are_redirected_to_the_dashboard(): void
    {
        $this->seed(RoleSeeder::class);

        foreach (['admin', 'super_admin'] as $roleName) {
            $user = User::factory()->create(['password' => 'Password123!']);
            $user->assignRole($roleName);
            $this->get(route('admin.login'));

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'Password123!',
            ])->assertRedirect(route('admin.dashboard'));

            $this->assertAuthenticatedAs($user);
            auth()->logout();
        }
    }

    public function test_privileged_login_renders_the_two_factor_challenge(): void
    {
        $this->seed(RoleSeeder::class);

        $superAdmin = User::factory()->create(['password' => 'Password123!']);
        $superAdmin->forceFill([
            'two_factor_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $superAdmin->assignRole('super_admin');

        $this->get(route('admin.login'));
        $this->post(route('login'), [
            'email' => $superAdmin->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('two-factor.login'));

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Staff verification')
            ->assertSee('name="code"', false)
            ->assertSee('name="recovery_code"', false);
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

    public function test_admin_with_confirmation_timestamp_but_no_mfa_secret_is_rejected(): void
    {
        $this->artisan('db:seed', ['--class' => RoleSeeder::class])->assertOk();

        $admin = User::factory()->create();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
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
        $admin->forceFill([
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_authenticated_user_can_open_password_confirmation_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.confirm'))
            ->assertOk()
            ->assertSee('Confirm your password');
    }

    public function test_user_can_enable_mfa_and_load_the_authenticator_qr_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('two-factor.enable'))
            ->assertRedirect();

        $this->assertNotNull($user->fresh()->two_factor_secret);

        $this->get(route('two-factor.qr-code'))
            ->assertOk()
            ->assertJsonStructure(['svg']);
    }

    public function test_trusted_admin_provisioning_requires_confirmed_mfa(): void
    {
        $this->artisan('db:seed', ['--class' => RoleSeeder::class])->assertOk();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'two_factor_confirmed_at' => now(),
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

    public function test_local_demo_users_receive_only_the_permissions_of_their_role(): void
    {
        $this->app->detectEnvironment(static fn () => 'local');
        config(['app.demo_account_password' => 'local-demo-password-123']);
        $this->seed(RoleSeeder::class);

        $this->seed(DemoUserSeeder::class);

        foreach (['super_admin', 'admin', 'agent', 'customer'] as $roleName) {
            $demoUser = User::query()->where('email', 'demo.'.$roleName.'@example.test')->firstOrFail();
            $rolePermissions = Role::findByName($roleName, 'web')->permissions->pluck('name')->sort()->values()->all();
            $userPermissions = $demoUser->getAllPermissions()->pluck('name')->sort()->values()->all();

            $this->assertSame([$roleName], $demoUser->getRoleNames()->all());
            $this->assertSame($rolePermissions, $userPermissions);
            $this->assertNotNull($demoUser->email_verified_at);
        }

        $this->seed(DemoUserSeeder::class);

        $this->assertDatabaseCount('users', 4);
    }

    public function test_demo_users_are_not_seeded_outside_local_environment(): void
    {
        $this->app->detectEnvironment(static fn () => 'production');
        config(['app.demo_account_password' => 'local-demo-password-123']);
        $this->seed(RoleSeeder::class);

        $this->seed(DemoUserSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }
}
