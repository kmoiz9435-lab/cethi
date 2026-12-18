<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\PortEntry;
use App\Models\ShippingLine;
use Illuminate\Http\Request;

class PortController extends Controller
{
    public function index(Request $request)
    {
        $query = PortEntry::with(['shippingLine', 'jobOrder.customer']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('entry_no', 'like', "%{$q}%")
                    ->orWhere('container_no', 'like', "%{$q}%")
                    ->orWhere('port_name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }
        if ($request->filled('type')) {
            $query->where('entry_type', $request->type);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('entry_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('entry_date', '<=', $request->to_date);
        }

        $entries = $query->orderByDesc('entry_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $totalEntries = PortEntry::count();
        $totalCharges = (float) PortEntry::sum('charges');

        return view('port.index', compact('entries', 'totalEntries', 'totalCharges'));
    }

    public function create(Request $request)
    {
        return view('port.form', $this->formData(new PortEntry([
            'entry_date' => now()->toDateString(),
            'entry_type' => 'gate_in',
            'job_order_id' => $request->query('job_order_id'),
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['entry_no'] = next_number(PortEntry::class, 'entry_no', 'PE');
        $data['created_by'] = auth()->id();
        $entry = PortEntry::create($data);
        log_activity('port', "Port Entry {$entry->entry_no} added");

        return redirect()->route('port.index')->with('success', "Port Entry {$entry->entry_no} add ho gayi.");
    }

    public function edit(PortEntry $port)
    {
        return view('port.form', $this->formData($port));
    }

    public function update(Request $request, PortEntry $port)
    {
        $port->update($this->validated($request));
        log_activity('port', "Port Entry {$port->entry_no} updated");

        return redirect()->route('port.index')->with('success', "Port Entry {$port->entry_no} update ho gayi.");
    }

    public function destroy(PortEntry $port)
    {
        $no = $port->entry_no;
        $port->delete();
        log_activity('port', "Port Entry {$no} deleted");

        return redirect()->route('port.index')->with('success', "Port Entry {$no} delete ho gayi.");
    }

    public function print(PortEntry $port)
    {
        $port->load(['shippingLine', 'jobOrder.customer']);
        return view('port.print', ['entry' => $port]);
    }

    private function formData(PortEntry $port): array
    {
        return [
            'entry' => $port,
            'lines' => ShippingLine::orderBy('name')->get(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'types' => ['gate_in', 'gate_out', 'empty_return', 'other'],
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'entry_type' => ['required', 'in:gate_in,gate_out,empty_return,other'],
            'container_no' => ['nullable', 'string', 'max:50'],
            'shipping_line_id' => ['nullable', 'exists:shipping_lines,id'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'port_name' => ['nullable', 'string', 'max:150'],
            'entry_date' => ['required', 'date'],
            'charges' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['charges'] = $data['charges'] ?? 0;

        return $data;
    }
}
