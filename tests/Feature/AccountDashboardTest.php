<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_customer_can_open_account_overview_with_standard_account_links(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee(route('account.orders.index'), false)
            ->assertSee(route('account.addresses.index'), false)
            ->assertSee(route('account.wishlist.index'), false)
            ->assertSee(route('account.settings'), false)
            ->assertSee('Multi-factor authentication');
    }

    public function test_account_settings_page_exposes_profile_password_and_security_actions(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('account.settings'))
            ->assertOk()
            ->assertSee(route('user-profile-information.update'), false)
            ->assertSee(route('user-password.update'), false)
            ->assertSee(route('account.security'), false)
            ->assertSee('current_password')
            ->assertSee('password_confirmation');
    }

    public function test_guest_is_redirected_to_login_from_account_overview_and_settings(): void
    {
        $this->get(route('account.index'))
            ->assertRedirect(route('login'));

        $this->get(route('account.settings'))
            ->assertRedirect(route('login'));
    }
}
