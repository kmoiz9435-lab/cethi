<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\Transport;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class TransportController extends Controller
{
    public function index(Request $request)
    {
        $query = Transport::with(['vehicle', 'jobOrder.customer']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('trip_no', 'like', "%{$q}%")
                    ->orWhere('driver_name', 'like', "%{$q}%")
                    ->orWhere('from_location', 'like', "%{$q}%")
                    ->orWhere('to_location', 'like', "%{$q}%")
                    ->orWhereHas('vehicle', fn ($v) => $v->where('vehicle_no', 'like', "%{$q}%"));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('trip_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('trip_date', '<=', $request->to_date);
        }

        $transports = $query->orderByDesc('trip_date')->orderByDesc('id')->paginate(10)->withQueryString();

        $all = Transport::where('status', '!=', 'cancelled');
        $summary = [
            'trips' => Transport::count(),
            'fare' => (float) (clone $all)->sum('fare_amount'),
            'diesel' => (float) (clone $all)->sum('diesel_amount'),
            'other' => (float) (clone $all)->sum('other_expense'),
        ];
        $summary['total'] = $summary['fare'] + $summary['diesel'] + $summary['other'];

        return view('transport.index', compact('transports', 'summary'));
    }

    public function create(Request $request)
    {
        return view('transport.form', $this->formData(new Transport([
            'trip_date' => now()->toDateString(),
            'status' => 'planned',
            'job_order_id' => $request->query('job_order_id'),
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['trip_no'] = next_number(Transport::class, 'trip_no', 'TR');
        $data['created_by'] = auth()->id();
        $trip = Transport::create($data);
        log_activity('transport', "New Transport Trip {$trip->trip_no} created");

        return redirect()->route('transport.index')->with('success', "Trip {$trip->trip_no} ban gaya.");
    }

    public function edit(Transport $transport)
    {
        return view('transport.form', $this->formData($transport));
    }

    public function update(Request $request, Transport $transport)
    {
        $transport->update($this->validated($request));
        log_activity('transport', "Trip {$transport->trip_no} updated");

        return redirect()->route('transport.index')->with('success', "Trip {$transport->trip_no} update ho gaya.");
    }

    public function destroy(Transport $transport)
    {
        $no = $transport->trip_no;
        $transport->delete();
        log_activity('transport', "Trip {$no} deleted");

        return redirect()->route('transport.index')->with('success', "Trip {$no} delete ho gaya.");
    }

    public function print(Transport $transport)
    {
        $transport->load(['vehicle', 'jobOrder.customer']);
        return view('transport.print', ['transport' => $transport]);
    }

    private function formData(Transport $transport): array
    {
        return [
            'transport' => $transport,
            'vehicles' => Vehicle::orderBy('vehicle_no')->get(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'statuses' => ['planned', 'in_transit', 'completed', 'cancelled'],
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'transport_name' => ['required', 'string', 'max:150'],
            'transport_phone' => ['nullable', 'string', 'max:50'],
            'transport_address' => ['nullable', 'string', 'max:255'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'driver_name' => ['nullable', 'string', 'max:150'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'from_location' => ['nullable', 'string', 'max:150'],
            'to_location' => ['nullable', 'string', 'max:150'],
            'trip_date' => ['nullable', 'date'],
            'fare_amount' => ['nullable', 'numeric', 'min:0'],
            'diesel_amount' => ['nullable', 'numeric', 'min:0'],
            'other_expense' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:planned,in_transit,completed,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['trip_date'] = $data['trip_date'] ?? now()->toDateString();
        $data['fare_amount'] = $data['fare_amount'] ?? 0;
        $data['status'] = $data['status'] ?? 'planned';
        $data['diesel_amount'] = $data['diesel_amount'] ?? 0;
        $data['other_expense'] = $data['other_expense'] ?? 0;

        return $data;
    }
}
