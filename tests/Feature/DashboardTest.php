<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ColdTrip;
use App\Models\Driver;
use App\Models\Truck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_admin_dashboard_lists_driver_accounts(): void
    {
        User::factory()->create(['role' => 'admin']);
        User::factory()->create(['name' => 'Zed Driver', 'role' => 'driver']);
        User::factory()->create(['name' => 'Amy Driver', 'role' => 'driver']);

        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->has('drivers', 2)
                ->where('drivers.0.name', 'Amy Driver')
                ->where('drivers.1.name', 'Zed Driver'));
    }

    public function test_driver_dashboard_shows_only_the_schedule_page(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('driver-schedule')
                ->has('trips', 0));
    }

    public function test_driver_only_sees_trips_assigned_to_their_profile_and_cannot_access_admin_routes(): void
    {
        $assignedDriver = Driver::create(['driver_name' => 'Alex Driver']);
        $otherDriver = Driver::create(['driver_name' => 'Morgan Driver']);
        $truck = Truck::create(['truck_plate' => 'ABC123']);
        $driver = User::factory()->create([
            'role' => 'driver',
            'driver_id' => $assignedDriver->id,
        ]);

        ColdTrip::create([
            'driver_id' => $assignedDriver->id,
            'truck_id' => $truck->id,
            'dispatch_time' => '2026-11-27 08:00:00',
        ]);
        $otherTrip = ColdTrip::create([
            'driver_id' => $otherDriver->id,
            'dispatch_time' => '2026-11-28 08:00:00',
        ]);

        $this->actingAs($driver)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('driver-schedule')
                ->has('trips', 1)
                ->where('trips.0.truck.truck_plate', 'ABC123')
                ->missing('trips.0.temp_compliance_status')
                ->missing('trips.0.driver_id'));

        $this->get(route('trucks.index'))->assertForbidden();
        $this->get(route('cold-trips.index'))->assertForbidden();
        $this->get(route('cold-trips.show', $otherTrip))->assertForbidden();
        $this->get(route('drivers.index'))->assertForbidden();
        $this->patch(route('cold-trips.accept', $otherTrip))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('cold-trips.index'))
            ->assertOk();
    }
}
