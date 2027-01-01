<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\JobOrder;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()
            ->withSum(['jobOrders as billed' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
            ->withSum('payments as received', 'amount');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('company', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $customers = $query->orderBy('name')->paginate(10)->withQueryString();

        $totalBilled = (float) JobOrder::where('status', '!=', 'cancelled')->sum('total_amount');
        $totalReceived = (float) CustomerPayment::sum('amount');

        return view('customers.index', compact('customers', 'totalBilled', 'totalReceived'));
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $customer = Customer::create($data);
        log_activity('customer', "Customer {$customer->name} added");

        return redirect()->route('customers.show', $customer)->with('success', 'Customer add ho gaya.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['jobOrders' => fn ($q) => $q->orderByDesc('order_date')->orderByDesc('id'),
            'payments' => fn ($q) => $q->with('jobOrder')->orderByDesc('payment_date')->orderByDesc('id'),
            'vouchers' => fn ($q) => $q->with('jobOrder')->orderByDesc('voucher_date')->orderByDesc('id')]);
        $orders = JobOrder::where('customer_id', $customer->id)->orderByDesc('id')->get();

        return view('customers.show', compact('customer', 'orders'));
    }

    public function print(Customer $customer)
    {
        $customer->load([
            'jobOrders' => fn ($q) => $q->orderBy('order_date')->orderBy('id'),
            'payments' => fn ($q) => $q->with('jobOrder')->orderBy('payment_date')->orderBy('id'),
            'vouchers' => fn ($q) => $q->with('jobOrder')->orderBy('voucher_date')->orderBy('id'),
        ]);

        $ob = (float) ($customer->opening_balance ?? 0);
        $billed = $customer->totalBilled() + ($ob > 0 ? $ob : 0);
        $received = $customer->totalReceived() + ($ob < 0 ? abs($ob) : 0);
        $balance = $billed - $received;

        return view('customers.print', compact('customer', 'billed', 'received', 'balance'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request));
        log_activity('customer', "Customer {$customer->name} updated");

        return redirect()->route('customers.show', $customer)->with('success', 'Customer update ho gaya.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->jobOrders()->exists()) {
            return back()->with('error', 'Is customer ke job orders mojood hain. Pehle unhein delete karein.');
        }
        $name = $customer->name;
        $customer->delete();
        log_activity('customer', "Customer {$name} deleted");

        return redirect()->route('customers.index')->with('success', "Customer {$name} delete ho gaya.");
    }

    public function storePayment(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'string', 'max:50'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['customer_id'] = $customer->id;
        $data['created_by'] = auth()->id();
        CustomerPayment::create($data);
        log_activity('payment', pkr($data['amount']) . " received from {$customer->name}");

        return back()->with('success', 'Payment record ho gayi.');
    }

    public function destroyPayment(CustomerPayment $payment)
    {
        $customerId = $payment->customer_id;
        $amount = $payment->amount;
        $payment->delete();
        log_activity('payment', pkr($amount) . ' payment entry deleted');

        return redirect()->route('customers.show', $customerId)->with('success', 'Payment entry delete ho gayi.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        return $data;
    }
}
