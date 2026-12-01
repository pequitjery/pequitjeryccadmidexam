<?php

namespace App\Http\Controllers;

use App\Models\ColdTrip;
use App\Models\Truck;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = request()->user();

        if ($user->role === 'driver') {
            $trips = $user->driver_id === null
                ? collect()
                : ColdTrip::query()
                    ->where('driver_id', $user->driver_id)
                    ->with([
                        'truck:id,truck_plate',
                        'departureHub:id,hub_name',
                        'destinationHub:id,hub_name',
                    ])
                    ->orderByRaw('dispatch_time IS NULL')
                    ->orderBy('dispatch_time')
                    ->get([
                        'id',
                        'truck_id',
                        'departure_hub_id',
                        'destination_hub_id',
                        'dispatch_time',
                        'arrival_time',
                    ]);

            return Inertia::render('driver-schedule', [
                'trips' => $trips,
            ]);
        }

        $trips = ColdTrip::query()
            ->with(['truck', 'driver', 'cargoType', 'departureHub', 'destinationHub']);

        return Inertia::render('dashboard', [
            'totalTrucks' => Truck::count(),
            'totalTrips' => (clone $trips)->count(),
            'compliantTrips' => (clone $trips)->where('temp_compliance_status', 'Accept')->count(),
            'temperatureAlerts' => (clone $trips)
                ->whereRaw('max_logged_temp IS NOT NULL AND required_temp_c IS NOT NULL AND max_logged_temp > required_temp_c + 2')
                ->count(),
            'pendingTrips' => (clone $trips)->where('temp_compliance_status', 'Pending')->count(),
            'alertTrips' => (clone $trips)
                ->whereRaw('max_logged_temp IS NOT NULL AND required_temp_c IS NOT NULL AND max_logged_temp > required_temp_c + 2')
                ->latest('dispatch_time')
                ->take(5)
                ->get(),
            'recentTrips' => (clone $trips)
                ->latest('dispatch_time')
                ->take(8)
                ->get(),
            'drivers' => User::query()->where('role', 'driver')->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
