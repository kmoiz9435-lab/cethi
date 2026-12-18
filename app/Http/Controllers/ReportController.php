<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Investor;
use App\Models\JobOrder;
use App\Models\SecurityDeposit;
use App\Models\Staff;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'deposits');
        $allowed = ['deposits', 'customers', 'jobs', 'expenses', 'salary', 'investors'];
        if (! in_array($tab, $allowed, true)) {
            $tab = 'deposits';
        }

        $data = [];
        $q = trim((string) $request->query('q', ''));
        $from = $request->query('from');
        $to = $request->query('to');

        if ($tab === 'deposits') {
            $depQuery = SecurityDeposit::with(['shippingLine', 'jobOrder.customer', 'investor'])->orderByDesc('deposit_date');
            if ($from) $depQuery->whereDate('deposit_date', '>=', $from);
            if ($to) $depQuery->whereDate('deposit_date', '<=', $to);
            if ($q !== '') {
                $depQuery->where(function ($w) use ($q) {
                    $w->where('deposit_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhereHas('shippingLine', fn ($s) => $s->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('jobOrder.customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $deposits = $depQuery->get();
            $byLine = $deposits->groupBy(fn ($d) => $d->shippingLine->name ?? 'Unknown')->map(function ($group, $name) {
                return [
                    'name' => $name,
                    'count' => $group->count(),
                    'pending_count' => $group->filter(fn ($d) => ! $d->isClosed())->count(),
                    'deposited' => (float) $group->sum('deposit_amount'),
                    'refunded' => (float) $group->sum('refund_amount'),
                    'outstanding' => (float) $group->sum(fn ($d) => $d->outstanding()),
                    'deducted' => (float) $group->sum(fn ($d) => $d->deduction()),
                ];
            })->sortByDesc('outstanding')->values();
            $open = $deposits->filter(fn ($d) => ! $d->isClosed())->values();
            $data = compact('byLine', 'open', 'deposits');
        }

        if ($tab === 'customers') {
            $customers = Customer::query()
                ->withSum(['jobOrders as billed' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
                ->withSum('payments as received', 'amount')
                ->orderBy('name')->get();
            $data = compact('customers');
        }

        if ($tab === 'jobs') {
            $orders = JobOrder::with(['customer', 'transports', 'portEntries', 'expenses'])
                ->orderByDesc('order_date')->orderByDesc('id')->get();
            $data = compact('orders');
        }

        if ($tab === 'expenses') {
            $query = Expense::query();
            if ($from) {
                $query->whereDate('expense_date', '>=', $from);
            }
            if ($to) {
                $query->whereDate('expense_date', '<=', $to);
            }
            $expenses = $query->orderByDesc('expense_date')->get();
            $byMonth = $expenses->groupBy(fn ($e) => substr((string) $e->expense_date, 0, 7))->map(fn ($g) => [
                'count' => $g->count(),
                'total' => (float) $g->sum('amount'),
            ])->sortKeysDesc();
            $byCategory = $expenses->groupBy('category')->map(fn ($g) => [
                'count' => $g->count(),
                'total' => (float) $g->sum('amount'),
            ])->sortByDesc('total');
            $data = compact('byMonth', 'byCategory', 'expenses', 'from', 'to');
        }

        if ($tab === 'salary') {
            $staff = Staff::with('payments')->orderBy('name')->get();
            $data = compact('staff');
        }

        if ($tab === 'investors') {
            $investors = Investor::with('transactions')->orderBy('name')->get();
            $data = compact('investors');
        }

        return view('reports.index', array_merge([
            'tab' => $tab,
            'tabs' => [
                'deposits' => 'Security Deposits',
                'customers' => 'Customer Ledger',
                'jobs' => 'Job Order Profit / Loss',
                'expenses' => 'Expenses',
                'salary' => 'Staff Salary',
                'investors' => 'Investors',
            ],
        ], $data));
    }
}
