<?php

namespace Tests\Feature\Customer;

use App\Models\Address;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_customer_can_save_address_and_set_only_one_default(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->post('/account/addresses', $this->addressData('Home', true))
            ->assertRedirect();

        $firstAddress = Address::query()->firstOrFail();
        $this->actingAs($customer)
            ->post('/account/addresses', $this->addressData('Work', true))
            ->assertRedirect();

        $this->assertSame(2, Address::query()->where('user_id', $customer->id)->count());
        $this->assertSame(1, Address::query()->where('user_id', $customer->id)->where('is_default', true)->count());
        $this->assertFalse($firstAddress->fresh()->is_default);
    }

    public function test_customer_cannot_view_or_modify_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $owner->assignRole('customer');
        $otherCustomer->assignRole('customer');
        $address = $owner->addresses()->create($this->addressData('Private Address', true));

        $this->actingAs($otherCustomer)
            ->get('/account/addresses')
            ->assertOk()
            ->assertDontSee('Private Address');

        $this->actingAs($otherCustomer)
            ->patch('/account/addresses/'.$address->id, $this->addressData('Changed Address', false))
            ->assertNotFound();

        $this->assertSame('Private Address', $address->fresh()->recipient_name);
    }

    private function addressData(string $recipientName, bool $isDefault): array
    {
        return [
            'recipient_name' => $recipientName,
            'phone' => '+2348000000000',
            'address_line_1' => '42 Market Street',
            'address_line_2' => '',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'postal_code' => '100001',
            'delivery_instructions' => 'Call upon arrival',
            'is_default' => $isDefault,
        ];
    }
}
