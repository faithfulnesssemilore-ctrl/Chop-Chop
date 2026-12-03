<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guest_cannot_access_product_management(): void
    {
        $this->get(route('admin.products.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_product_management(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_agent_cannot_access_product_management(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $this->actingAs($agent)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_the_panel_and_product_list(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        Product::factory()->create(['name' => 'Store catalog item']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Overview');

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Store catalog item')
            ->assertSee('Designed & developed by DataDropX');
    }

    public function test_admin_role_cannot_manage_roles_or_security_settings(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $this->assertTrue($admin->can('manage_products'));
        $this->assertFalse($admin->can('manage_roles'));
        $this->assertFalse($admin->can('manage_store_settings'));
        $this->assertTrue($superAdmin->can('manage_roles'));
    }

    public function test_suspended_admin_is_logged_out_before_accessing_the_panel(): void
    {
        $admin = User::factory()->create(['status' => User::STATUS_SUSPENDED]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('account');
    }

    public function test_admin_can_create_product_for_the_storefront_catalog(): void
    {
        $admin = $this->createConfirmedMfaAdmin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Admin-created pepper soup',
                'category' => 'Soups',
                'description' => 'A freshly prepared pepper soup.',
                'price' => '2450.50',
                'stock_quantity' => 12,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status');

        $product = Product::query()->where('name', 'Admin-created pepper soup')->firstOrFail();

        $this->assertSame(245050, $product->price_cents);
        $this->assertSame(12, $product->stock_quantity);
        $this->assertTrue($product->is_active);

        $this->get(route('home'))->assertSee('Admin-created pepper soup');
    }

    public function test_admin_can_upload_a_product_image(): void
    {
        Storage::fake('public');
        $admin = $this->createConfirmedMfaAdmin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Image-tested product',
                'category' => 'Sides',
                'description' => 'A product with a verified image upload.',
                'price' => '500.00',
                'stock_quantity' => 4,
                'is_active' => '1',
                'image' => UploadedFile::fake()->image('side.webp'),
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('name', 'Image-tested product')->firstOrFail();

        $this->assertStringStartsWith('products/', $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertSame(Storage::disk('public')->url($product->image_path), $product->imageUrl());
    }

    public function test_admin_can_edit_product_and_unpublish_it(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $product = Product::factory()->create(['name' => 'Original storefront name']);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Updated storefront name',
                'category' => $product->category,
                'description' => $product->description,
                'price' => '3210.75',
                'stock_quantity' => 8,
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Updated storefront name', $product->name);
        $this->assertSame(321075, $product->price_cents);
        $this->assertFalse($product->is_active);
        $this->get(route('home'))->assertDontSee('Updated storefront name');
    }

    public function test_public_registration_assigns_only_the_customer_role(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'New customer',
            'email' => 'new-customer@example.test',
            'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
        ]);

        $response->assertRedirect();
        $user = User::query()->where('email', 'new-customer@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasAnyRole(['admin', 'super_admin', 'agent']));
    }

    public function test_super_admin_can_be_provisioned_from_a_verified_account(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->artisan('app:provision-super-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->hasRole('super_admin'));
    }

    public function test_admin_can_be_provisioned_from_a_verified_account(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->artisan('app:provision-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->hasRole('admin'));
        $this->assertFalse($user->fresh()->hasRole('super_admin'));
    }

    private function createConfirmedMfaAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $admin->assignRole('admin');

        return $admin;
    }
}
