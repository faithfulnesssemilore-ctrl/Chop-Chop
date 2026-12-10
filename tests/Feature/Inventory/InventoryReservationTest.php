<?php

namespace Tests\Feature\Inventory;

use App\Models\Cart;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InventoryReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_authorized_admin_can_adjust_variant_stock_and_record_movement(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $variant = $this->createActiveVariant(5);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_delta' => 3,
                'reason' => 'Received supplier replenishment.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(8, Inventory::query()->where('variant_id', $variant->id)->firstOrFail()->quantity_on_hand);
        $this->assertDatabaseHas('inventory_movements', [
            'variant_id' => $variant->id,
            'movement_type' => 'manual_adjustment',
            'quantity' => 3,
            'actor_id' => $admin->id,
        ]);
    }

    public function test_inventory_adjustment_cannot_make_available_stock_negative(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $variant = $this->createActiveVariant(2);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_delta' => -3,
                'reason' => 'Damaged stock correction.',
            ])
            ->assertSessionHasErrors('quantity_delta');

        $this->assertSame(2, Inventory::query()->where('variant_id', $variant->id)->firstOrFail()->quantity_on_hand);
        $this->assertDatabaseMissing('inventory_movements', ['variant_id' => $variant->id]);
    }

    public function test_customer_cannot_adjust_inventory(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $variant = $this->createActiveVariant(5);

        $this->actingAs($customer)
            ->post(route('admin.inventory.adjust', $variant), [
                'quantity_delta' => 1,
                'reason' => 'Unauthorized change.',
            ])
            ->assertForbidden();

        $this->assertSame(0, InventoryMovement::query()->count());
    }

    public function test_admin_can_view_inventory_and_recent_movements(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $variant = $this->createActiveVariant(5);
        app(InventoryService::class)->adjust($variant->id, 2, 'Supplier delivery.', $admin->id);

        $this->actingAs($admin)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee('Inventory')
            ->assertSee($variant->sku)
            ->assertSee('Supplier delivery.')
            ->assertSee('name="quantity_delta"', false);
    }

    public function test_customer_cannot_view_inventory_management(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.inventory.index'))
            ->assertForbidden();
    }

    public function test_low_stock_inventory_is_detected_at_the_configured_threshold(): void
    {
        $variant = $this->createActiveVariant(5);
        $inventory = Inventory::query()->where('variant_id', $variant->id)->firstOrFail();
        $inventory->update(['quantity_on_hand' => 5, 'low_stock_threshold' => 5]);

        $lowStock = app(InventoryService::class)->getLowStockInventory();

        $this->assertTrue($lowStock->contains(fn (Inventory $record): bool => $record->variant_id === $variant->id));
    }

    public function test_low_stock_uses_available_quantity_after_reservations(): void
    {
        $variant = $this->createActiveVariant(10);
        $inventory = Inventory::query()->where('variant_id', $variant->id)->firstOrFail();
        $inventory->update([
            'quantity_on_hand' => 10,
            'reserved_quantity' => 8,
            'low_stock_threshold' => 5,
        ]);

        $lowStock = app(InventoryService::class)->getLowStockInventory();

        $this->assertTrue($lowStock->contains(fn (Inventory $record): bool => $record->variant_id === $variant->id));
    }

    public function test_variant_checkout_reserves_inventory_transactionally(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);
        $variant = $product->variants()->create([
            'sku' => 'CHECKOUT-MEDIUM',
            'title' => '12-inch Medium / Classic',
            'attributes' => ['size' => 'Medium', 'slices' => 8, 'crust' => 'Classic'],
            'price_minor' => 2299,
            'is_active' => true,
            'is_default' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => 2]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
            ->assertOk();

        $this->assertDatabaseHas('cart_items', [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        config([
            'services.paystack.secret_key' => 'sk_test_for_tests_only',
            'services.paystack.webhook_secret' => 'whsec_test_for_tests_only',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => function (HttpRequest $request) {
                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/test-authorization',
                        'access_code' => 'test-access-code',
                        'reference' => $request['reference'],
                    ],
                ]);
            },
        ]);

        $this->post(route('checkout.store'), [
            'idempotency_key' => 'f1b5e6e8-6b63-4e6a-a7e8-1a8ebf7d6bb1',
            'customer_name' => 'Inventory Customer',
            'customer_email' => 'inventory@example.test',
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Inventory Street',
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('inventory', [
            'variant_id' => $variant->id,
            'quantity_on_hand' => 2,
            'reserved_quantity' => 2,
        ]);
        $this->assertDatabaseHas('order_items', ['variant_id' => $variant->id, 'quantity' => 2]);
    }

    public function test_reserve_confirm_and_expired_release_are_transactional(): void
    {
        $variant = $this->createActiveVariant(5);
        $inventoryService = app(InventoryService::class);

        $reservation = $inventoryService->reserve([
            ['variant_id' => $variant->id, 'quantity' => 3],
        ], expiresAt: now()->subMinute());

        $inventory = Inventory::query()->where('variant_id', $variant->id)->firstOrFail();
        $this->assertSame(5, $inventory->quantity_on_hand);
        $this->assertSame(3, $inventory->reserved_quantity);

        $released = $inventoryService->releaseExpiredReservations();
        $releasedAgain = $inventoryService->releaseExpiredReservations();

        $inventory->refresh();
        $this->assertSame(1, $released);
        $this->assertSame(0, $releasedAgain);
        $this->assertSame(0, $inventory->reserved_quantity);
        $this->assertSame('expired', $reservation->fresh()->status);

        $confirmedReservation = $inventoryService->reserve([
            ['variant_id' => $variant->id, 'quantity' => 2],
        ]);
        $confirmed = $inventoryService->confirm($confirmedReservation->id);

        $inventory->refresh();
        $this->assertSame('confirmed', $confirmed->status);
        $this->assertSame(3, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->reserved_quantity);

        $inventoryService->confirm($confirmedReservation->id);
        $inventory->refresh();
        $this->assertSame(3, $inventory->quantity_on_hand);
    }

    private function createActiveVariant(int $stock): ProductVariant
    {
        $product = Product::factory()->create(['stock_quantity' => $stock]);

        $variant = $product->variants()->create([
            'sku' => 'INV-'.fake()->unique()->numerify('####'),
            'title' => 'Inventory variant',
            'attributes' => ['size' => 'Medium'],
            'price_minor' => 1000,
            'is_active' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => $stock]);

        return $variant;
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
