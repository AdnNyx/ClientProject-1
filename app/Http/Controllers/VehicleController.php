<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VehicleCategory;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Vehicle::class);

        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');

        $vehicles = Vehicle::query()
            ->withCount('inspections')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('test_number', 'like', "%{$search}%")
                        ->orWhere('plate_number', 'like', "%{$search}%")
                        ->orWhere('chassis_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%");
                });
            })
            ->when(in_array($category, VehicleCategory::values(), true), fn ($q) => $q->where('vehicle_category', $category))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'search' => $search,
            'category' => $category,
            'categories' => VehicleCategory::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Vehicle::class);

        return view('vehicles.create', [
            'categories' => VehicleCategory::cases(),
        ]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $vehicle = Vehicle::query()->create($request->validated());

        return redirect()
            ->route('vehicles.index')
            ->with('success', "Kendaraan {$vehicle->plate_number} ({$vehicle->test_number}) berhasil didaftarkan.");
    }

    public function edit(Vehicle $vehicle): View
    {
        Gate::authorize('update', $vehicle);

        return view('vehicles.edit', [
            'vehicle' => $vehicle,
            'categories' => VehicleCategory::cases(),
        ]);
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($request->validated());

        return redirect()
            ->route('vehicles.index')
            ->with('success', "Data kendaraan {$vehicle->plate_number} berhasil diperbarui.");
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('delete', $vehicle);

        if ($vehicle->hasInspections()) {
            return redirect()
                ->route('vehicles.index')
                ->with('error', "Kendaraan {$vehicle->plate_number} tidak dapat dihapus karena sudah memiliki riwayat pengujian.");
        }

        $plate = $vehicle->plate_number;
        $vehicle->delete();

        return redirect()
            ->route('vehicles.index')
            ->with('success', "Data kendaraan {$plate} berhasil diarsipkan (soft delete).");
    }
}
