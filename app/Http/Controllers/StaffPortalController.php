<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\JobOrder;
use App\Models\Staff;
use Illuminate\Http\Request;

class StaffPortalController extends Controller
{
    public function index(Request $request)
    {
        $ownStaff = Staff::where('user_id', auth()->id())->first();
        $allStaff = Staff::where('is_active', true)->orderBy('name')->get();

        if ($ownStaff && ! in_array(auth()->user()->role ?? '', ['admin', 'accountant'], true)) {
            $member = $ownStaff;
        } else {
            $staffId = $request->query('staff_id');
            $member = $staffId ? Staff::find($staffId) : ($ownStaff ?? $allStaff->first());
        }

        $ledger = collect();
        $totalGiven = 0.0;
        $totalSpent = 0.0;
        $balance = 0.0;

        if ($member) {
            $payments = $member->payments()->whereIn('type', ['daily', 'advance'])->get();
            $expenses = $member->expenses()->with('jobOrder')->get();

            $entries = collect();
            foreach ($payments as $p) {
                $entries->push([
                    'date' => $p->pay_date,
                    'sort_id' => $p->id,
                    'type' => 'plus',
                    'title' => ucfirst($p->type) . ' Payment Assigned (' . ($p->payment_method ?: 'Cash') . ')',
                    'detail' => $p->notes ?: 'Cash given to staff',
                    'job_order' => null,
                    'plus' => (float) $p->amount,
                    'minus' => 0.0,
                ]);
            }

            foreach ($expenses as $e) {
                $entries->push([
                    'date' => $e->expense_date,
                    'sort_id' => $e->id,
                    'type' => 'minus',
                    'title' => $e->category . ' (' . $e->expense_no . ')',
                    'detail' => $e->description ?: ($e->notes ?: '-'),
                    'job_order' => $e->jobOrder?->order_no,
                    'plus' => 0.0,
                    'minus' => (float) $e->amount,
                ]);
            }

            $running = 0.0;
            $ledger = $entries->sortBy([
                ['date', 'asc'],
                ['sort_id', 'asc'],
            ])->map(function ($row) use (&$running) {
                $running += $row['plus'] - $row['minus'];
                $row['balance'] = $running;
                return $row;
            })->values();

            $totalGiven = (float) $payments->sum('amount');
            $totalSpent = (float) $expenses->sum('amount');
            $balance = $totalGiven - $totalSpent;
        }

        $jobOrders = JobOrder::orderByDesc('id')->limit(100)->get(['id', 'order_no']);
        $categories = Expense::categories();
        $bankAccounts = \App\Models\Account::orderBy('title')->get();

        return view('staff.portal', compact(
            'member', 'allStaff', 'ledger', 'totalGiven', 'totalSpent', 'balance', 'jobOrders', 'categories', 'bankAccounts'
        ));
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data['expense_no'] = next_number(Expense::class, 'expense_no', 'EXP', 4);
        $data['payment_method'] = 'cash';
        $data['created_by'] = auth()->id();

        $expense = Expense::create($data);
        $staff = Staff::find($data['staff_id']);
        log_activity('expenses', "Staff {$staff->name} recorded expense {$expense->expense_no} (" . pkr($expense->amount) . ")");

        return redirect()->route('staff.portal', ['staff_id' => $staff->id])
            ->with('success', 'Expense record ho gaya aur ledger update ho gaya.');
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'pay_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $staff = Staff::findOrFail($data['staff_id']);

        \App\Models\StaffPayment::create([
            'staff_id' => $staff->id,
            'amount' => $data['amount'],
            'type' => 'advance',
            'pay_date' => $data['pay_date'],
            'payment_method' => $data['payment_method'],
            'notes' => $data['notes'] ?: 'Cash assigned for expenses',
            'created_by' => auth()->id(),
        ]);

        log_activity('staff', pkr($data['amount']) . " assigned to {$staff->name} via {$data['payment_method']}");

        return redirect()->route('staff.portal', ['staff_id' => $staff->id])
            ->with('success', 'Payment (+ Cash) ledger me add ho gayi.');
    }
}
