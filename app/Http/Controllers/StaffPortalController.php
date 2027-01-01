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
            $staffOb = (float) ($member->opening_balance ?? 0);
            if ($staffOb != 0.0) {
                $entries->push([
                    'date' => '0000-00-00',
                    'sort_id' => 0,
                    'type' => $staffOb > 0 ? 'plus' : 'minus',
                    'title' => 'Opening Balance',
                    'detail' => 'Initial staff opening balance',
                    'job_order' => null,
                    'plus' => $staffOb > 0 ? $staffOb : 0.0,
                    'minus' => $staffOb < 0 ? abs($staffOb) : 0.0,
                    'edit_url' => route('staff.edit', $member),
                    'print_url' => null,
                ]);
            }
            $voucherNos = $payments->map(function ($p) {
                if (preg_match('/Voucher\s+([A-Z0-9-]+)/i', (string) $p->notes, $m)) {
                    return $m[1];
                }
                return null;
            })->filter()->unique()->values();
            $linkedVouchers = $voucherNos->isNotEmpty()
                ? \App\Models\Voucher::whereIn('voucher_no', $voucherNos)->get()->keyBy('voucher_no')
                : collect();

            foreach ($payments as $p) {
                $linkedVoucher = null;
                if (preg_match('/Voucher\s+([A-Z0-9-]+)/i', (string) $p->notes, $m)) {
                    $linkedVoucher = $linkedVouchers->get($m[1]);
                }
                $entries->push([
                    'date' => $p->pay_date,
                    'sort_id' => $p->id,
                    'type' => 'plus',
                    'title' => ucfirst($p->type) . ' Payment Assigned (' . ($p->payment_method ?: 'Cash') . ')',
                    'detail' => $p->notes ?: 'Cash given to staff',
                    'job_order' => null,
                    'plus' => (float) $p->amount,
                    'minus' => 0.0,
                    'edit_url' => $linkedVoucher ? route('vouchers.edit', $linkedVoucher) : route('staff.show', $member),
                    'print_url' => $linkedVoucher ? route('vouchers.print', $linkedVoucher) : null,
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
                    'edit_url' => route('expenses.edit', $e),
                    'print_url' => route('expenses.print-one', $e),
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

            $jobWiseSummary = $expenses->whereNotNull('job_order_id')
                ->groupBy('job_order_id')
                ->map(function ($grp) {
                    $jo = $grp->first()->jobOrder;
                    return [
                        'job_order_id' => $jo?->id,
                        'order_no' => $jo?->order_no ?? '-',
                        'count' => $grp->count(),
                        'total' => (float) $grp->sum('amount'),
                    ];
                })->sortByDesc('total')->values();

            $generalExpenseTotal = (float) $expenses->whereNull('job_order_id')->sum('amount');
            $generalExpenseCount = $expenses->whereNull('job_order_id')->count();

            $totalGiven = (float) $payments->sum('amount') + ($staffOb > 0 ? $staffOb : 0.0);
            $totalSpent = (float) $expenses->sum('amount') + ($staffOb < 0 ? abs($staffOb) : 0.0);
            $balance = $totalGiven - $totalSpent;
        }

        $jobWiseSummary = $jobWiseSummary ?? collect();
        $generalExpenseTotal = $generalExpenseTotal ?? 0.0;
        $generalExpenseCount = $generalExpenseCount ?? 0;

        $scope = $request->query('scope', 'all');
        if (! in_array($scope, ['all', 'job', 'general'], true)) {
            $scope = 'all';
        }
        $filteredLedger = match ($scope) {
            'job' => $ledger->filter(fn ($r) => ! empty($r['job_order']))->values(),
            'general' => $ledger->filter(fn ($r) => empty($r['job_order']))->values(),
            default => $ledger,
        };

        $staffSummaries = collect();
        $summarySource = ($ownStaff && ! in_array(auth()->user()->role ?? '', ['admin', 'accountant'], true))
            ? collect([$ownStaff])
            : $allStaff;

        foreach ($summarySource as $s) {
            $sOb = (float) ($s->opening_balance ?? 0);
            $sGiven = (float) $s->payments()->whereIn('type', ['daily', 'advance'])->sum('amount') + ($sOb > 0 ? $sOb : 0.0);
            $sSpent = (float) $s->expenses()->sum('amount') + ($sOb < 0 ? abs($sOb) : 0.0);
            $staffSummaries->push([
                'id' => $s->id,
                'emp_no' => $s->emp_no,
                'name' => $s->name,
                'designation' => $s->designation ?: '-',
                'given' => $sGiven,
                'spent' => $sSpent,
                'outstanding' => $sGiven - $sSpent,
            ]);
        }

        $jobOrders = JobOrder::orderByDesc('id')->limit(100)->get(['id', 'order_no']);
        $categories = Expense::categories();
        $bankAccounts = \App\Models\Account::orderBy('title')->get();

        return view('staff.portal', compact(
            'member', 'allStaff', 'ledger', 'filteredLedger', 'scope', 'totalGiven', 'totalSpent', 'balance', 'jobOrders', 'categories', 'bankAccounts', 'staffSummaries', 'jobWiseSummary', 'generalExpenseTotal', 'generalExpenseCount'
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
