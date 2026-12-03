<?php

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_admin_can_make_a_valid_order_transition_and_record_history(): void
    {
        $admin = $this->createConfirmedAdmin();
        $order = $this->createOrder('paid');

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), [
                'status' => 'processing',
                'reason' => 'Kitchen accepted the order.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => 'paid',
            'to_status' => 'processing',
            'actor_id' => $admin->id,
            'reason' => 'Kitchen accepted the order.',
        ]);
    }

    public function test_invalid_order_transition_is_rejected_without_state_or_history_changes(): void
    {
        $admin = $this->createConfirmedAdmin();
        $order = $this->createOrder('payment_pending');

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), [
                'status' => 'completed',
                'reason' => 'Skipped payment and preparation.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('payment_pending', $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_customer_cannot_update_order_status(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $order = $this->createOrder('paid');

        $this->actingAs($customer)
            ->patch(route('admin.orders.status', $order), [
                'status' => 'processing',
            ])
            ->assertForbidden();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    private function createOrder(string $status): Order
    {
        $owner = User::factory()->create();

        return Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => (string) Str::uuid(),
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street',
            'status' => $status,
            'total_cents' => 1299,
            'user_id' => $owner->id,
        ]);
    }

    private function createConfirmedAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $admin->assignRole('admin');

        return $admin;
    }
}
