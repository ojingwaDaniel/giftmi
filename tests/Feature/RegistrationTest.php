<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_offers_customer_and_seller_account_types(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('A customer')
            ->assertSee('A seller');
    }

    public function test_customer_can_register_when_roles_have_not_been_seeded(): void
    {
        $response = $this->post(route('register.store'), $this->registrationDetails('customer'));

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
        $this->assertSame('Customer', Role::query()->where('name', 'customer')->value('label'));
    }

    public function test_seller_registration_continues_to_the_seller_application(): void
    {
        $this->post(route('register.store'), $this->registrationDetails('seller'))
            ->assertRedirect(route('seller.application.create'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('role_user', [
            'user_id' => User::query()->where('email', 'seller@example.com')->value('id'),
            'role_id' => Role::query()->where('name', 'customer')->value('id'),
        ]);

        $this->get(route('seller.application.create'))
            ->assertOk()
            ->assertSee('Let’s get to know your business.');
    }

    /** @return array<string, string> */
    private function registrationDetails(string $accountType): array
    {
        return [
            'account_type' => $accountType,
            'name' => 'Merrivanta User',
            'email' => $accountType.'@example.com',
            'password' => 'thoughtful-password-123',
            'password_confirmation' => 'thoughtful-password-123',
        ];
    }
}
