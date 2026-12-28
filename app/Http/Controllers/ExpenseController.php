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
        // Multi-row Excel-style submission
        if ($request->has('items') && is_array($request->input('items'))) {
            $header = $request->validate([
                'staff_id' => ['nullable', 'exists:staff,id'],
                'job_order_id' => ['nullable', 'exists:job_orders,id'],
                'expense_date' => ['required', 'date'],
                'port_invoice' => ['nullable', 'string', 'max:120'],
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

            if (! empty($header['staff_id'])) {
                $staff = \App\Models\Staff::find($header['staff_id']);
                if ($staff) {
                    $given = (float) $staff->payments()->whereIn('type', ['daily', 'advance'])->sum('amount');
                    $spent = (float) $staff->expenses()->sum('amount');
                    $available = $given - $spent;
                    if ($totalAmt > $available + 0.009) {
                        return back()->withInput()->withErrors([
                            'amount' => "{$staff->name} ke paas sirf " . pkr(max(0, $available)) . " balance hai. Total (" . pkr($totalAmt) . ") zyada hai.",
                        ]);
                    }
                }
            }

            $portInv = trim((string) ($header['port_invoice'] ?? ''));
            $createdCount = 0;
            foreach ($rows as $row) {
                $desc = $row['description'];
                if ($portInv !== '') {
                    $desc = trim("Port Inv: {$portInv}" . ($desc !== '' ? " — {$desc}" : ''));
                }
                $expense = Expense::create([
                    'expense_no' => next_number(Expense::class, 'expense_no', 'EX'),
                    'category' => $row['category'],
                    'description' => $desc !== '' ? $desc : null,
                    'amount' => $row['amount'],
                    'expense_date' => $header['expense_date'],
                    'job_order_id' => $header['job_order_id'] ?? null,
                    'staff_id' => $header['staff_id'] ?? null,
                    'payment_method' => 'Staff Cash',
                    'created_by' => auth()->id(),
                ]);
                log_activity('expense', "Expense {$expense->expense_no} of " . pkr($expense->amount) . " recorded ({$expense->category})");
                $createdCount++;
            }

            return redirect()->route('expenses.index')->with('success', "{$createdCount} expense entry(ies) total " . pkr($totalAmt) . " save ho gayi.");
        }

        $data = $this->validated($request);
        $data['payment_method'] = $data['payment_method'] ?: 'Staff Cash';
        if (! empty($data['staff_id'])) {
            $staff = \App\Models\Staff::find($data['staff_id']);
            if ($staff) {
                $given = (float) $staff->payments()->whereIn('type', ['daily', 'advance'])->sum('amount');
                $spent = (float) $staff->expenses()->sum('amount');
                $available = $given - $spent;
                if ((float) $data['amount'] > $available + 0.009) {
                    return back()->withInput()->withErrors([
                        'amount' => "{$staff->name} ke paas sirf " . pkr(max(0, $available)) . " balance hai. Is se zyada expense nahi ho sakta.",
                    ]);
                }
            }
        }
        $data['expense_no'] = next_number(Expense::class, 'expense_no', 'EX');
        $data['created_by'] = auth()->id();
        $expense = Expense::create($data);
        log_activity('expense', "Expense {$expense->expense_no} of " . pkr($expense->amount) . " recorded ({$expense->category})");

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->expense_no} record ho gaya.");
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

        return view('expenses.batch_edit', array_merge(compact('items'), $this->formData(new Expense())));
    }

    public function batchUpdate(Request $request)
    {
        $rows = $request->input('items', []);
        $updated = 0;
        foreach ($rows as $row) {
            if (empty($row['id'])) {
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
                'expense_date' => $row['expense_date'] ?? $expense->expense_date,
                'job_order_id' => ! empty($row['job_order_id']) ? $row['job_order_id'] : null,
                'staff_id' => ! empty($row['staff_id']) ? $row['staff_id'] : null,
                'payment_method' => $row['payment_method'] ?? $expense->payment_method,
            ]);
            $updated++;
        }

        return redirect()->route('expenses.index')->with('success', "{$updated} expense row(s) update ho gayin.");
    }

    public function edit(Expense $expense)
    {
        return view('expenses.form', $this->formData($expense));
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $this->validated($request);
        if (! empty($data['staff_id'])) {
            $staff = \App\Models\Staff::find($data['staff_id']);
            if ($staff) {
                $given = (float) $staff->payments()->whereIn('type', ['daily', 'advance'])->sum('amount');
                $spent = (float) $staff->expenses()->where('id', '!=', $expense->id)->sum('amount');
                $available = $given - $spent;
                if ((float) $data['amount'] > $available + 0.009) {
                    return back()->withInput()->withErrors([
                        'amount' => "{$staff->name} ke paas sirf " . pkr(max(0, $available)) . " balance hai. Is se zyada expense nahi ho sakta.",
                    ]);
                }
            }
        }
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
