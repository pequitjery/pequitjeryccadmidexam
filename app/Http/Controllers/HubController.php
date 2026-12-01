<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHubRequest;
use App\Http\Requests\UpdateHubRequest;
use App\Models\Hub;
use App\Services\HubService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HubController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('catalog/index', [
            'title' => 'Hubs',
            'singular' => 'Hub',
            'basePath' => '/hubs',
            'deleteLinkedTrips' => true,
            'items' => Hub::query()
                ->withCount(['departureTrips', 'destinationTrips'])
                ->orderBy('hub_name')
                ->paginate(10)
                ->withQueryString()
                ->through(fn (Hub $hub) => [
                    'id' => $hub->id,
                    'name' => $hub->hub_name,
                    'cold_trips_count' => $hub->departure_trips_count + $hub->destination_trips_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return $this->form('Add Hub', '/hubs', 'post', '');
    }

    public function store(StoreHubRequest $request, HubService $service): RedirectResponse
    {
        $service->create($request->validated());

        return to_route('hubs.index')->with('success', 'Hub added successfully.');
    }

    public function edit(Hub $hub): Response
    {
        return $this->form('Edit Hub', "/hubs/{$hub->id}", 'put', $hub->hub_name);
    }

    public function update(UpdateHubRequest $request, Hub $hub, HubService $service): RedirectResponse
    {
        $service->update($hub->id, $request->validated());

        return to_route('hubs.index')->with('success', 'Hub updated successfully.');
    }

    public function destroy(Hub $hub): RedirectResponse
    {
        $deletedTrips = DB::transaction(function () use ($hub): int {
            $deletedTrips = $hub->departureTrips()->delete();
            $deletedTrips += $hub->destinationTrips()->delete();
            $hub->delete();

            return $deletedTrips;
        });

        return to_route('hubs.index')->with(
            'success',
            "Hub and {$deletedTrips} related cold trip(s) deleted successfully.",
        );
    }

    private function form(string $title, string $action, string $method, string $value): Response
    {
        return Inertia::render('catalog/form', [
            'title' => $title,
            'collectionTitle' => 'Hubs',
            'singular' => 'Hub',
            'basePath' => '/hubs',
            'fieldName' => 'hub_name',
            'fieldLabel' => 'Hub name',
            'action' => $action,
            'method' => $method,
            'value' => $value,
        ]);
    }
}
