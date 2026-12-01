<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCargoTypeRequest;
use App\Http\Requests\UpdateCargoTypeRequest;
use App\Models\CargoType;
use App\Services\CargoTypeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CargoTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('catalog/index', [
            'title' => 'Cargo Types',
            'singular' => 'Cargo type',
            'basePath' => '/cargo-types',
            'deleteLinkedTrips' => true,
            'items' => CargoType::query()
                ->withCount('coldTrips')
                ->orderBy('cargo_type')
                ->paginate(10)
                ->withQueryString()
                ->through(fn (CargoType $cargoType) => [
                    'id' => $cargoType->id,
                    'name' => $cargoType->cargo_type,
                    'cold_trips_count' => $cargoType->cold_trips_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return $this->form('Add Cargo Type', '/cargo-types', 'post', '');
    }

    public function store(StoreCargoTypeRequest $request, CargoTypeService $service): RedirectResponse
    {
        $service->create($request->validated());

        return to_route('cargo-types.index')->with('success', 'Cargo type added successfully.');
    }

    public function edit(CargoType $cargoType): Response
    {
        return $this->form('Edit Cargo Type', "/cargo-types/{$cargoType->id}", 'put', $cargoType->cargo_type);
    }

    public function update(
        UpdateCargoTypeRequest $request,
        CargoType $cargoType,
        CargoTypeService $service,
    ): RedirectResponse
    {
        $service->update($cargoType->id, $request->validated());

        return to_route('cargo-types.index')->with('success', 'Cargo type updated successfully.');
    }

    public function destroy(CargoType $cargoType): RedirectResponse
    {
        $deletedTrips = DB::transaction(function () use ($cargoType): int {
            $deletedTrips = $cargoType->coldTrips()->delete();
            $cargoType->delete();

            return $deletedTrips;
        });

        return to_route('cargo-types.index')->with(
            'success',
            "Cargo type and {$deletedTrips} related cold trip(s) deleted successfully.",
        );
    }

    private function form(string $title, string $action, string $method, string $value): Response
    {
        return Inertia::render('catalog/form', [
            'title' => $title,
            'collectionTitle' => 'Cargo Types',
            'singular' => 'Cargo type',
            'basePath' => '/cargo-types',
            'fieldName' => 'cargo_type',
            'fieldLabel' => 'Cargo type',
            'action' => $action,
            'method' => $method,
            'value' => $value,
        ]);
    }
}
