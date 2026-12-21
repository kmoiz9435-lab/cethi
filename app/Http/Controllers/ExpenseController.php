<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\JobOrder;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $filteredTotal = (float) (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $categories = Expense::categories();
        $grandTotal = (float) Expense::sum('amount');

        return view('expenses.index', compact('expenses', 'categories', 'filteredTotal', 'grandTotal'));
    }

    public function print(Request $request)
    {
        $expenses = $this->filteredQuery($request)->orderByDesc('expense_date')->orderByDesc('id')->get();

        return view('expenses.print', [
            'expenses' => $expenses,
            'total' => (float) $expenses->sum('amount'),
            'filters' => $request->only(['q', 'category', 'from', 'to']),
        ]);
    }

    public function printOne(Expense $expense)
    {
        $expense->load(['jobOrder.customer', 'vehicle']);

        return view('expenses.print_one', ['expense' => $expense]);
    }

    public function create(Request $request)
    {
        return view('expenses.form', $this->formData(new Expense([
            'expense_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'job_order_id' => $request->query('job_order_id'),
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['expense_no'] = next_number(Expense::class, 'expense_no', 'EX');
        $data['created_by'] = auth()->id();
        $expense = Expense::create($data);
        log_activity('expense', "Expense {$expense->expense_no} of " . pkr($expense->amount) . " recorded ({$expense->category})");

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->expense_no} record ho gaya.");
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', $this->formData($expense));
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));
        log_activity('expense', "Expense {$expense->expense_no} updated");

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->expense_no} update ho gaya.");
    }

    public function destroy(Expense $expense)
    {
        $no = $expense->expense_no;
        $expense->delete();
        log_activity('expense', "Expense {$no} deleted");

        return redirect()->route('expenses.index')->with('success', "Expense {$no} delete ho gaya.");
    }

    private function filteredQuery(Request $request)
    {
        $query = Expense::with(['jobOrder.customer', 'vehicle']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('expense_no', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%");
            });
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('from')) {
            $query->whereDate('expense_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('expense_date', '<=', $request->to);
        }

        return $query;
    }

    private function formData(Expense $expense): array
    {
        return [
            'expense' => $expense,
            'categories' => Expense::categories(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'vehicles' => Vehicle::orderBy('vehicle_no')->get(),
            'methods' => ['Cash', 'Bank Transfer', 'Cheque', 'Online'],
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
