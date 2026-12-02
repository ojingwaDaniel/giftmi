<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Route::middleware(['web', 'auth', 'role:administrator,super_administrator'])
            ->get('/administrator-area', fn () => 'ok');
    }

    public function test_registration_creates_a_customer_account(): void
    {
        $response = $this->post(route('register.store'), [
            'account_type' => 'customer',
            'name' => 'A User',
            'email' => 'customer@example.com',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);

        $user = User::query()->where('email', 'customer@example.com')->firstOrFail();

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('super_administrator'));
    }

    public function test_homepage_loads_the_vue_storefront_shell_and_server_props(): void
    {
        $this->get(route('home', ['q' => 'Bloom']))
            ->assertOk()
            ->assertSee('id="app"', false)
            ->assertSee('window.merrivantaPage', false)
            ->assertSee('initialSearch', false)
            ->assertSee('Bloom')
            ->assertSee('Preparing your storefront');
    }

    public function test_registration_rejects_a_short_password(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'A User',
            'email' => 'customer@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'customer@example.com']);
    }

    public function test_role_middleware_denies_users_without_the_required_role(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get('/administrator-area');

        $response->assertForbidden();
    }

    public function test_role_middleware_allows_users_with_a_permitted_role(): void
    {
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($user)->get('/administrator-area')->assertOk();
    }

    public function test_permissions_are_granted_through_roles(): void
    {
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->assertTrue($user->hasPermission('review_sellers'));
        $this->assertFalse($user->hasPermission('manage_marketplace'));
    }

    public function test_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'a-strong-password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_sign_in_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
