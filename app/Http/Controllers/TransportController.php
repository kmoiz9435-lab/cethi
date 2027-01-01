<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\Transport;
use App\Models\Vehicle;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TransportController extends Controller
{
    public function index(Request $request)
    {
        $query = Transport::query()
            ->whereNotNull('transport_name')
            ->whereRaw("TRIM(transport_name) != ''");

        $allRows = $query->orderBy('transport_name')->orderByDesc('id')->get();

        $transportNames = $allRows->pluck('transport_name')
            ->map(fn ($n) => strtolower(trim((string) $n)))
            ->filter()
            ->unique()
            ->values();

        $paymentVouchers = Voucher::where('type', 'payment')
            ->where(function ($w) use ($transportNames) {
                foreach ($transportNames as $tn) {
                    $w->orWhereRaw('LOWER(TRIM(party)) = ?', [$tn]);
                }
            })
            ->when($transportNames->isEmpty(), fn ($w) => $w->whereRaw('1 = 0'))
            ->get();

        $grouped = $allRows->groupBy(fn ($t) => strtolower(trim((string) $t->transport_name)))
            ->map(function ($group, $norm) use ($paymentVouchers) {
                $primary = $group->first(fn ($t) => filled($t->transport_phone) || filled($t->transport_address) || filled($t->notes))
                    ?? $group->first();

                $opening = (float) $group->sum('opening_balance');
                $total = (float) $group->sum(fn ($t) => $t->totalCost());
                $paid = (float) $paymentVouchers
                    ->filter(fn ($v) => strtolower(trim((string) $v->party)) === $norm)
                    ->unique('id')
                    ->sum('amount');

                return (object) [
                    'id' => $primary->id,
                    'model' => $primary,
                    'transport_name' => trim((string) $primary->transport_name),
                    'transport_phone' => $group->pluck('transport_phone')->first(fn ($v) => filled($v)),
                    'transport_address' => $group->pluck('transport_address')->first(fn ($v) => filled($v)),
                    'notes' => $group->pluck('notes')->first(fn ($v) => filled($v)),
                    'opening_balance' => $opening,
                    'total' => $total,
                    'paid' => $paid,
                    'balance' => $opening + $total - $paid,
                ];
            })
            ->sortBy('transport_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        if ($request->filled('q')) {
            $q = strtolower(trim((string) $request->q));
            $grouped = $grouped->filter(function ($item) use ($q) {
                return str_contains(strtolower((string) $item->transport_name), $q)
                    || str_contains(strtolower((string) $item->transport_phone), $q)
                    || str_contains(strtolower((string) $item->transport_address), $q)
                    || str_contains(strtolower((string) $item->notes), $q);
            })->values();
        }

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $transports = new LengthAwarePaginator(
            $grouped->forPage($page, $perPage)->values(),
            $grouped->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('transport.index', compact('transports'));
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
            'opening_balance' => ['nullable', 'numeric'],
            'status' => ['nullable', 'in:planned,in_transit,completed,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['trip_date'] = $data['trip_date'] ?? now()->toDateString();
        $data['fare_amount'] = $data['fare_amount'] ?? 0;
        $data['status'] = $data['status'] ?? 'planned';
        $data['diesel_amount'] = $data['diesel_amount'] ?? 0;
        $data['other_expense'] = $data['other_expense'] ?? 0;
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        return $data;
    }
}
