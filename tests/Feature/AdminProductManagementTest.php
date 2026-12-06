<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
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
            ->assertRedirect(route('admin.login'));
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
            ->assertSee('Overview')
            ->assertSee('Sign out');

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Store catalog item')
            ->assertSee('Designed & developed by DataDropX');
    }

    public function test_dashboard_uses_paid_at_and_shows_actionable_daily_metrics(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $customer = User::factory()->create();
        $makeOrder = static fn (string $status): Order => Order::query()->create([
            'user_id' => $customer->id,
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => (string) Str::uuid(),
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street',
            'status' => $status,
            'total_cents' => 123456,
        ]);

        $paidTodayOrder = $makeOrder('paid');
        $paidTodayPayment = $paidTodayOrder->payment()->create([
            'idempotency_key' => (string) Str::uuid(),
            'provider' => 'paystack',
            'amount_cents' => 123456,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $paidTodayPayment->forceFill(['created_at' => now()->subDay()])->saveQuietly();

        $paidYesterdayOrder = $makeOrder('completed');
        $paidYesterdayOrder->payment()->create([
            'idempotency_key' => (string) Str::uuid(),
            'provider' => 'paystack',
            'amount_cents' => 570000,
            'status' => 'paid',
            'paid_at' => now()->subDay(),
        ]);
        $makeOrder('payment_pending');

        $product = Product::factory()->create(['name' => 'Low stock test soup']);
        $activeVariant = $product->variants()->create([
            'sku' => 'DASH-LOW-001',
            'title' => 'Bowl',
            'attributes' => ['size' => 'Bowl'],
            'price_minor' => 3000,
            'is_active' => true,
        ]);
        $activeVariant->inventory()->update([
            'quantity_on_hand' => 3,
            'reserved_quantity' => 1,
            'low_stock_threshold' => 2,
        ]);

        $inactiveVariant = $product->variants()->create([
            'sku' => 'DASH-INACTIVE-001',
            'title' => 'Inactive size',
            'attributes' => ['size' => 'Inactive'],
            'price_minor' => 4000,
            'is_active' => false,
        ]);
        Inventory::query()->create([
            'variant_id' => $inactiveVariant->id,
            'quantity_on_hand' => 0,
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('todayPaidSales', 1234.56)
            ->assertViewHas('ordersToday', 3)
            ->assertViewHas('ordersToProcess', 1)
            ->assertViewHas('lowStockCount', 1)
            ->assertSeeText('Low stock test soup')
            ->assertDontSeeText('DASH-INACTIVE-001');
    }

    public function test_dashboard_hides_module_data_and_links_without_module_permissions(): void
    {
        Role::findByName('admin', 'web')->syncPermissions(['view_admin_dashboard']);
        $admin = $this->createConfirmedMfaAdmin();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('ordersToday', null)
            ->assertViewHas('ordersToProcess', null)
            ->assertViewHas('lowStockCount', null)
            ->assertDontSee('href="'.route('admin.orders.index').'"', false)
            ->assertDontSee('href="'.route('admin.inventory.index').'"', false)
            ->assertDontSee('href="'.route('admin.products.index').'"', false);
    }

    public function test_admin_catalog_shows_variant_price_and_available_stock(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $product = Product::factory()->create([
            'price_cents' => 5000,
            'stock_quantity' => 99,
            'name' => 'Variant-managed menu item',
        ]);
        $regular = $product->variants()->create([
            'sku' => 'ADMIN-LIST-REGULAR',
            'title' => 'Regular',
            'attributes' => ['size' => 'Regular'],
            'price_minor' => 2500,
            'is_active' => true,
        ]);
        $large = $product->variants()->create([
            'sku' => 'ADMIN-LIST-LARGE',
            'title' => 'Large',
            'attributes' => ['size' => 'Large'],
            'price_minor' => 4000,
            'is_active' => true,
        ]);
        $regular->inventory()->update(['quantity_on_hand' => 5, 'reserved_quantity' => 2]);
        $large->inventory()->update(['quantity_on_hand' => 2, 'reserved_quantity' => 0]);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('From ₦25.00')
            ->assertSee('5 units across 2 variants')
            ->assertDontSee('₦50.00');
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
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'product.created',
            'subject_id' => $product->id,
        ]);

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
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'product.updated',
            'subject_id' => $product->id,
        ]);
        $this->get(route('home'))->assertDontSee('Updated storefront name');
    }

    public function test_variant_product_edit_does_not_expose_legacy_price_or_stock_fields(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $product = Product::factory()->create([
            'price_cents' => 5000,
            'stock_quantity' => 12,
        ]);
        $product->variants()->create([
            'sku' => 'LEGACY-FIELDS-TEST',
            'title' => 'Regular',
            'attributes' => ['size' => 'Regular'],
            'price_minor' => 2500,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertDontSee('id="price"', false)
            ->assertDontSee('id="stock_quantity"', false);

        $this->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'name' => 'Updated variant product',
                'category' => $product->category,
                'description' => $product->description,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(5000, $product->fresh()->price_cents);
        $this->assertSame(12, $product->fresh()->stock_quantity);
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
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->artisan('app:provision-super-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->hasRole('super_admin'));
    }

    public function test_admin_can_be_provisioned_from_a_verified_account(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->artisan('app:provision-admin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->hasRole('admin'));
        $this->assertFalse($user->fresh()->hasRole('super_admin'));
    }

    private function createConfirmedMfaAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'two_factor_secret' => Crypt::encryptString('test-two-factor-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $admin->assignRole('admin');

        return $admin;
    }
}
