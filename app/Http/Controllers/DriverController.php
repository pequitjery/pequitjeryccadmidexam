<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDriverRequest;
use App\Http\Requests\UpdateDriverRequest;
use App\Models\Driver;
use App\Services\DriverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('catalog/index', [
            'title' => 'Drivers',
            'singular' => 'Driver',
            'basePath' => '/drivers',
            'deleteLinkedTrips' => true,
            'items' => Driver::query()
                ->withCount('coldTrips')
                ->orderBy('driver_name')
                ->paginate(10)
                ->withQueryString()
                ->through(fn (Driver $driver) => [
                    'id' => $driver->id,
                    'name' => $driver->driver_name,
                    'cold_trips_count' => $driver->cold_trips_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return $this->form('Add Driver', '/drivers', 'post', '');
    }

    public function store(StoreDriverRequest $request, DriverService $service): RedirectResponse
    {
        $service->create($request->validated());

        return to_route('drivers.index')->with('success', 'Driver added successfully.');
    }

    public function edit(Driver $driver): Response
    {
        return $this->form('Edit Driver', "/drivers/{$driver->id}", 'put', $driver->driver_name);
    }

    public function update(UpdateDriverRequest $request, Driver $driver, DriverService $service): RedirectResponse
    {
        $service->update($driver->id, $request->validated());

        return to_route('drivers.index')->with('success', 'Driver updated successfully.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $deletedTrips = DB::transaction(function () use ($driver): int {
            $deletedTrips = $driver->coldTrips()->delete();
            $driver->delete();

            return $deletedTrips;
        });

        return to_route('drivers.index')->with(
            'success',
            "Driver and {$deletedTrips} related cold trip(s) deleted successfully.",
        );
    }

    private function form(string $title, string $action, string $method, string $value): Response
    {
        return Inertia::render('catalog/form', [
            'title' => $title,
            'collectionTitle' => 'Drivers',
            'singular' => 'Driver',
            'basePath' => '/drivers',
            'fieldName' => 'driver_name',
            'fieldLabel' => 'Driver name',
            'action' => $action,
            'method' => $method,
            'value' => $value,
        ]);
    }
}
