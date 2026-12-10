<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_nigerian_storefront_and_security_headers(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Chop Chop Naija', false)
            ->assertSee('navSearchBtn', false)
            ->assertSee('Naija heart.', false)
            ->assertSee(route('cart.show'), false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_guest_cannot_create_a_reservation(): void
    {
        $this->from(route('home'))
            ->post(route('reservations.store'), ['name' => 'Ada', 'email' => 'invalid'])
            ->assertRedirect(route('login'));
    }

    public function test_valid_reservation_contact_and_newsletter_requests_flash_success(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');

        $this->actingAs($customer)->post(route('reservations.store'), [
            'name' => 'Ada Okafor',
            'phone' => '+2348000000000',
            'email' => 'ada@example.com',
            'guests' => 2,
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'special_requests' => 'Window seat, please.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->post(route('contact.store'), [
            'name' => 'Ada Okafor',
            'email' => 'ada@example.com',
            'phone' => '+2348000000000',
            'subject' => 'general_inquiry',
            'message' => 'Please share your catering options.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->post(route('newsletter.store'), [
            'email' => 'ada@example.com',
        ])->assertRedirect()->assertSessionHas('success');
    }

    public function test_valid_form_submissions_are_persisted(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('newsletters', 0);

        $this->actingAs($customer)->post(route('reservations.store'), [
            'name' => 'Ada Okafor',
            'phone' => '+2348000000000',
            'email' => 'ada@example.com',
            'guests' => 2,
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'special_requests' => 'Window seat, please.',
        ]);

        $this->post(route('contact.store'), [
            'name' => 'Ada Okafor',
            'email' => 'ada@example.com',
            'phone' => '+2348000000000',
            'subject' => 'general_inquiry',
            'message' => 'Please share your catering options.',
        ]);

        $this->post(route('newsletter.store'), [
            'email' => 'ada@example.com',
        ]);

        $this->assertDatabaseHas('reservations', [
            'email' => $customer->email,
            'name' => $customer->name,
            'user_id' => $customer->id,
            'guests' => 2,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('contacts', [
            'email' => 'ada@example.com',
            'name' => 'Ada Okafor',
            'subject' => 'general_inquiry',
        ]);

        $this->assertDatabaseHas('newsletters', [
            'email' => 'ada@example.com',
        ]);

        $this->assertSame(1, Contact::query()->count());
        $this->assertSame(1, Reservation::query()->count());
        $this->assertSame(1, Newsletter::query()->count());
    }

    public function test_reservation_creation_notifies_admin_and_super_admin_accounts(): void
    {
        $this->seed(RoleSeeder::class);
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        $this->actingAs($customer)->post(route('reservations.store'), [
            'phone' => '+2348000000000',
            'guests' => 4,
            'date' => now()->addDay()->toDateString(),
            'time' => '19:00',
            'special_requests' => 'Window seat.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('reservations', [
            'user_id' => $customer->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $customer->id,
        ]);
    }

    public function test_duplicate_newsletter_signup_does_not_create_duplicate_rows(): void
    {
        $this->post(route('newsletter.store'), [
            'email' => 'ADA@example.com',
        ])->assertRedirect()->assertSessionHas('success');

        $this->post(route('newsletter.store'), [
            'email' => ' ada@example.com ',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseCount('newsletters', 1);
        $this->assertDatabaseHas('newsletters', ['email' => 'ada@example.com']);
    }
}
