<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $query = Vehicle::withCount('transports')->orderBy('vehicle_no');
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('vehicle_no', 'like', "%{$q}%")
                    ->orWhere('type', 'like', "%{$q}%")
                    ->orWhere('owner_name', 'like', "%{$q}%");
            });
        }
        $vehicles = $query->paginate(10)->withQueryString();
        return view('transport.vehicles', compact('vehicles'));
    }

    public function create()
    {
        return view('transport.vehicle_form', ['vehicle' => new Vehicle(['ownership' => 'company', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active', true);
        $vehicle = Vehicle::create($data);
        log_activity('vehicle', "Vehicle {$vehicle->vehicle_no} added");

        return redirect()->route('vehicles.index')->with('success', 'Vehicle add ho gaya.');
    }

    public function edit(Vehicle $vehicle)
    {
        return view('transport.vehicle_form', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $data = $this->validated($request, $vehicle->id);
        $data['is_active'] = $request->boolean('is_active');
        $vehicle->update($data);
        log_activity('vehicle', "Vehicle {$vehicle->vehicle_no} updated");

        return redirect()->route('vehicles.index')->with('success', 'Vehicle update ho gaya.');
    }

    public function destroy(Vehicle $vehicle)
    {
        $no = $vehicle->vehicle_no;
        $vehicle->delete();
        log_activity('vehicle', "Vehicle {$no} deleted");

        return redirect()->route('vehicles.index')->with('success', "Vehicle {$no} delete ho gaya.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'vehicle_no' => ['required', 'string', 'max:50', 'unique:vehicles,vehicle_no' . ($ignoreId ? ",{$ignoreId}" : '')],
            'type' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'ownership' => ['required', 'in:company,rented'],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
