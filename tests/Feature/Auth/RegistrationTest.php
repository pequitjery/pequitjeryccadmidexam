<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Driver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $this->get('/register')
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/register')
                ->where('isFirstAccount', true));
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => 'admin',
        ]);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_later_accounts_can_register_as_drivers_linked_to_a_driver_profile(): void
    {
        User::factory()->create(['role' => 'admin']);
        $driver = Driver::create(['driver_name' => 'Test Driver']);

        $this->post('/register', [
            'name' => 'Test Driver',
            'email' => 'driver@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'driver',
            'driver_id' => $driver->id,
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'driver@example.com',
            'role' => 'driver',
            'driver_id' => $driver->id,
        ]);
    }

    public function test_driver_registration_requires_an_available_driver_profile(): void
    {
        User::factory()->create(['role' => 'admin']);
        $driver = Driver::create(['driver_name' => 'Assigned Driver']);
        User::factory()->create(['role' => 'driver', 'driver_id' => $driver->id]);

        $this->from('/register')->post('/register', [
            'name' => 'Another Driver',
            'email' => 'another-driver@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'driver',
            'driver_id' => $driver->id,
        ])->assertSessionHasErrors('driver_id');

        $this->assertDatabaseMissing('users', ['email' => 'another-driver@example.com']);
    }

    public function test_later_accounts_cannot_register_as_dispatchers(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->from('/register')->post('/register', [
            'name' => 'Dispatcher',
            'email' => 'dispatcher@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'dispatcher',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'dispatcher@example.com']);
    }

    public function test_later_accounts_cannot_register_as_admin(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->from('/register')->post('/register', [
            'name' => 'Another Admin',
            'email' => 'another-admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'another-admin@example.com']);
    }
}
