<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobOrder;
use Illuminate\Http\Request;

class JobOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = JobOrder::with('customer');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('order_no', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('company', 'like', "%{$q}%"));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderByDesc('order_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $counts = JobOrder::statusCounts();
        $total = JobOrder::count();

        return view('job_orders.index', compact('orders', 'counts', 'total'));
    }

    public function create(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        return view('job_orders.form', [
            'order' => new JobOrder(['order_date' => now()->toDateString(), 'size' => '20ft', 'qty' => 1, 'status' => 'pending']),
            'customers' => $customers,
            'sizes' => ['20ft', '40ft', '40HC', 'Other'],
            'statuses' => ['pending', 'in_progress', 'completed', 'cancelled'],
            'selectedCustomer' => $request->query('customer_id'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['order_no'] = next_number(JobOrder::class, 'order_no', 'JO');
        $data['total_amount'] = round($data['qty'] * $data['rate'], 2);
        $data['created_by'] = auth()->id();

        $order = JobOrder::create($data);
        log_activity('job_order', "Job Order {$order->order_no} created for {$order->customer->name}");

        return redirect()->route('job-orders.show', $order)->with('success', "Job Order {$order->order_no} ban gaya.");
    }

    public function show(JobOrder $jobOrder)
    {
        $jobOrder->load(['customer', 'deposits.shippingLine', 'transports.vehicle', 'portEntries.shippingLine', 'expenses', 'payments']);
        return view('job_orders.show', ['order' => $jobOrder]);
    }

    public function edit(JobOrder $jobOrder)
    {
        return view('job_orders.form', [
            'order' => $jobOrder,
            'customers' => Customer::orderBy('name')->get(),
            'sizes' => ['20ft', '40ft', '40HC', 'Other'],
            'statuses' => ['pending', 'in_progress', 'completed', 'cancelled'],
            'selectedCustomer' => $jobOrder->customer_id,
        ]);
    }

    public function update(Request $request, JobOrder $jobOrder)
    {
        $data = $this->validated($request);
        $data['total_amount'] = round($data['qty'] * $data['rate'], 2);
        $jobOrder->update($data);
        log_activity('job_order', "Job Order {$jobOrder->order_no} updated");

        return redirect()->route('job-orders.show', $jobOrder)->with('success', 'Job Order update ho gaya.');
    }

    public function updateStatus(Request $request, JobOrder $jobOrder)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
        ]);
        $jobOrder->update(['status' => $data['status']]);
        log_activity('job_order', "Job Order {$jobOrder->order_no} marked as " . status_label($data['status']));

        return back()->with('success', 'Status update ho gaya.');
    }

    public function destroy(JobOrder $jobOrder)
    {
        $no = $jobOrder->order_no;
        $jobOrder->delete();
        log_activity('job_order', "Job Order {$no} deleted");

        return redirect()->route('job-orders.index')->with('success', "Job Order {$no} delete ho gaya.");
    }

    public function print(JobOrder $jobOrder)
    {
        $jobOrder->load(['customer', 'deposits.shippingLine']);
        return view('job_orders.print', ['order' => $jobOrder]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'description' => ['required', 'string', 'max:2000'],
            'size' => ['required', 'string', 'max:20'],
            'qty' => ['required', 'integer', 'min:1'],
            'rate' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
            'order_date' => ['required', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
