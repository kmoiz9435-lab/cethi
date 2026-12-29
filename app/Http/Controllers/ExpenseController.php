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
        $rawRows = $query->orderByDesc('expense_date')->orderByDesc('id')->get();
        $grouped = $rawRows->groupBy('expense_no')->map(function ($group) {
            $first = $group->first();
            $first->row_count = $group->count();
            $first->group_total = (float) $group->sum('amount');
            $first->group_ids = $group->pluck('id')->implode(',');
            $first->group_categories = $group->pluck('category')->filter()->unique()->values();
            $first->group_descriptions = $group->pluck('description')->filter()->unique()->implode(' | ');
            return $first;
        })->values();

        $perPage = 10;
        $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $expenses = new \Illuminate\Pagination\LengthAwarePaginator(
            $grouped->forPage($page, $perPage)->values(),
            $grouped->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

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
        // Multi-row Excel-style submission
        if ($request->has('items') && is_array($request->input('items'))) {
            $header = $request->validate([
                'staff_id' => ['nullable', 'exists:staff,id'],
                'job_order_id' => ['nullable', 'exists:job_orders,id'],
                'expense_date' => ['required', 'date'],
            ]);

            $rows = collect($request->input('items', []))
                ->map(fn ($r) => [
                    'category' => trim((string) ($r['category'] ?? '')),
                    'description' => trim((string) ($r['description'] ?? '')),
                    'amount' => (float) str_replace(',', '', (string) ($r['amount'] ?? 0)),
                ])
                ->filter(fn ($r) => $r['category'] !== '' && $r['amount'] > 0)
                ->values();

            if ($rows->isEmpty()) {
                return back()->withInput()->withErrors([
                    'items' => 'Kam az kam ek expense row (Category aur Amount) fill karein.',
                ]);
            }

            $totalAmt = (float) $rows->sum('amount');

            $sharedExpenseNo = next_number(Expense::class, 'expense_no', 'EX');
            $createdCount = 0;
            foreach ($rows as $row) {
                $desc = $row['description'];
                $expense = Expense::create([
                    'expense_no' => $sharedExpenseNo,
                    'category' => $row['category'],
                    'description' => $desc !== '' ? $desc : null,
                    'amount' => $row['amount'],
                    'expense_date' => $header['expense_date'],
                    'job_order_id' => $header['job_order_id'] ?? null,
                    'staff_id' => $header['staff_id'] ?? null,
                    'payment_method' => 'Staff Cash',
                    'created_by' => auth()->id(),
                ]);
                $createdCount++;
            }
            log_activity('expense', "Expense Voucher {$sharedExpenseNo} ({$createdCount} rows) of " . pkr($totalAmt) . " recorded");

            return redirect()->route('expenses.index')->with('success', "Expense Voucher {$sharedExpenseNo} ({$createdCount} rows, total " . pkr($totalAmt) . ") save ho gaya.");
        }

        $data = $this->validated($request);
        $data['payment_method'] = $data['payment_method'] ?: 'Staff Cash';
        $data['expense_no'] = next_number(Expense::class, 'expense_no', 'EX');
        $data['created_by'] = auth()->id();
        $expense = Expense::create($data);
        log_activity('expense', "Expense {$expense->expense_no} of " . pkr($expense->amount) . " recorded ({$expense->category})");

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->expense_no} record ho gaya.");
    }

    public function editVoucher(string $expenseNo)
    {
        $items = Expense::where('expense_no', $expenseNo)->orderBy('id')->get();
        abort_if($items->isEmpty(), 404);

        return view('expenses.batch_edit', array_merge(compact('items', 'expenseNo'), $this->formData(new Expense())));
    }

    public function batchEdit(Request $request)
    {
        $ids = array_filter(explode(',', (string) $request->query('ids', '')));
        $query = Expense::orderBy('id');
        if (! empty($ids)) {
            $query->whereIn('id', $ids);
        } elseif ($request->filled('expense_date')) {
            $query->whereDate('expense_date', $request->query('expense_date'));
        }
        $items = $query->get();
        $expenseNo = $items->first()?->expense_no;

        return view('expenses.batch_edit', array_merge(compact('items', 'expenseNo'), $this->formData(new Expense())));
    }

    public function batchUpdate(Request $request)
    {
        $sharedStaff = $request->has('staff_id') ? ($request->input('staff_id') ?: null) : null;
        $sharedJob = $request->has('job_order_id') ? ($request->input('job_order_id') ?: null) : null;
        $sharedDate = $request->input('expense_date');

        $deleteIds = array_filter((array) $request->input('delete_ids', []));
        $deleted = 0;
        if (! empty($deleteIds)) {
            $deleted = Expense::whereIn('id', $deleteIds)->delete();
            if ($deleted > 0) {
                log_activity('expense', "{$deleted} expense row(s) removed from voucher");
            }
        }

        $rows = $request->input('items', []);
        $updated = 0;
        foreach ($rows as $row) {
            if (empty($row['id']) || in_array($row['id'], $deleteIds)) {
                continue;
            }
            $expense = Expense::find($row['id']);
            if (! $expense) {
                continue;
            }
            $amount = (float) str_replace(',', '', (string) ($row['amount'] ?? 0));
            if ($amount <= 0) {
                continue;
            }
            $expense->update([
                'category' => trim((string) ($row['category'] ?? $expense->category)),
                'description' => trim((string) ($row['description'] ?? '')),
                'amount' => $amount,
                'expense_date' => $sharedDate ?: ($row['expense_date'] ?? $expense->expense_date),
                'job_order_id' => $request->has('job_order_id') ? $sharedJob : (! empty($row['job_order_id']) ? $row['job_order_id'] : null),
                'staff_id' => $request->has('staff_id') ? $sharedStaff : (! empty($row['staff_id']) ? $row['staff_id'] : null),
                'payment_method' => $row['payment_method'] ?? $expense->payment_method,
            ]);
            $updated++;
        }

        return redirect()->route('expenses.index')->with('success', "{$updated} expense row(s) update ho gayin.");
    }

    public function edit(Expense $expense)
    {
        $sameNoCount = Expense::where('expense_no', $expense->expense_no)->count();
        if ($sameNoCount > 1) {
            return redirect()->route('expenses.voucher.edit', ['expenseNo' => $expense->expense_no]);
        }

        return view('expenses.form', $this->formData($expense));
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $this->validated($request);
        $expense->update($data);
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
        $query = Expense::with(['jobOrder.customer', 'vehicle', 'staff']);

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
        $staffMembers = \App\Models\Staff::orderBy('name')->get()->map(function ($s) use ($expense) {
            $given = (float) $s->payments()->whereIn('type', ['daily', 'advance'])->sum('amount');
            $spent = (float) $s->expenses()
                ->when($expense->exists, fn ($q) => $q->where('id', '!=', $expense->id))
                ->sum('amount');
            $s->available_balance = $given - $spent;
            return $s;
        });

        return [
            'expense' => $expense,
            'categories' => Expense::categories(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'vehicles' => Vehicle::orderBy('vehicle_no')->get(),
            'staffMembers' => $staffMembers,
            'methods' => ['Cash', 'Bank Transfer', 'Cheque', 'Online'],
        ];
    }

    private function validated(Request $request): array
    {
        if ($request->has('amount') && is_string($request->input('amount'))) {
            $request->merge(['amount' => str_replace(',', '', trim($request->input('amount')))]);
        }

        return $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'staff_id' => ['nullable', 'exists:staff,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
