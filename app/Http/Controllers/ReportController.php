<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Investor;
use App\Models\JobOrder;
use App\Models\SecurityDeposit;
use App\Models\Staff;
use App\Models\Voucher;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'deposits');
        $allowed = ['deposits', 'customers', 'jobs', 'expenses', 'salary', 'investors', 'clearance', 'transport', 'port'];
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
            $custQuery = Customer::query()
                ->withSum(['jobOrders as billed' => fn ($jq) => $jq->where('status', '!=', 'cancelled')], 'total_amount')
                ->withSum('payments as received', 'amount')
                ->orderBy('name');
            if ($q !== '') {
                $custQuery->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('company', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            }
            $customers = $custQuery->get();

            $ledgerCustomer = null;
            $ledgerEntries = collect();
            $ledgerTotals = ['totalDebit' => 0.0, 'totalCredit' => 0.0, 'balance' => 0.0];

            if ($request->filled('customer_id')) {
                $ledgerCustomer = Customer::find($request->customer_id);
            }

            if ($ledgerCustomer) {
                $entries = collect();

                foreach ($ledgerCustomer->jobOrders()->orderBy('order_date')->orderBy('id')->get() as $order) {
                    $entries->push([
                        'date' => $order->order_date,
                        'doc' => $order->order_no,
                        'particulars' => 'Job Order – ' . \Illuminate\Support\Str::limit($order->description, 60),
                        'debit' => $order->status === 'cancelled' ? 0.0 : (float) $order->total_amount,
                        'credit' => 0.0,
                    ]);
                }

                foreach ($ledgerCustomer->payments()->with('jobOrder')->orderBy('payment_date')->orderBy('id')->get() as $payment) {
                    $entries->push([
                        'date' => $payment->payment_date,
                        'doc' => $payment->jobOrder->order_no ?? 'Payment',
                        'particulars' => 'Payment Received – ' . $payment->method . ($payment->reference ? ' – ' . $payment->reference : ''),
                        'debit' => 0.0,
                        'credit' => (float) $payment->amount,
                    ]);
                }

                foreach (Voucher::where('customer_id', $ledgerCustomer->id)->orderBy('voucher_date')->orderBy('id')->get() as $voucher) {
                    $entries->push([
                        'date' => $voucher->voucher_date,
                        'doc' => $voucher->voucher_no,
                        'particulars' => Voucher::typeLabel($voucher->type) . ($voucher->description ? ' – ' . $voucher->description : ''),
                        'debit' => $voucher->type === 'payment' ? (float) $voucher->amount : 0.0,
                        'credit' => $voucher->type === 'receipt' ? (float) $voucher->amount : 0.0,
                    ]);
                }

                $balance = 0.0;
                $totalDebit = 0.0;
                $totalCredit = 0.0;
                $ledgerEntries = $entries->sortBy('date')->values()->map(function ($entry) use (&$balance, &$totalDebit, &$totalCredit) {
                    $totalDebit += $entry['debit'];
                    $totalCredit += $entry['credit'];
                    $balance += $entry['debit'] - $entry['credit'];
                    $entry['balance'] = $balance;

                    return $entry;
                });
                $ledgerTotals = ['totalDebit' => $totalDebit, 'totalCredit' => $totalCredit, 'balance' => $balance];
            }

            $data = compact('customers', 'ledgerCustomer', 'ledgerEntries', 'ledgerTotals');
        }

        if ($tab === 'jobs') {
            $jobQuery = JobOrder::with(['customer', 'transports', 'portEntries', 'expenses'])
                ->orderByDesc('order_date')->orderByDesc('id');
            if ($from) $jobQuery->whereDate('order_date', '>=', $from);
            if ($to) $jobQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $jobQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $orders = $jobQuery->get();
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
            $stQuery = Staff::with('payments')->orderBy('name');
            if ($q !== '') {
                $stQuery->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('designation', 'like', "%{$q}%");
                });
            }
            $staff = $stQuery->get();
            $data = compact('staff');
        }

        if ($tab === 'investors') {
            $invQuery = Investor::with('transactions')->orderBy('name');
            if ($q !== '') {
                $invQuery->where('name', 'like', "%{$q}%");
            }
            $investors = $invQuery->get();

            $depInvQuery = SecurityDeposit::with(['investor', 'shippingLine', 'jobOrder'])
                ->where('paid_by', 'investor')
                ->whereNotNull('investor_id')
                ->orderByDesc('deposit_date');
            if ($from) $depInvQuery->whereDate('deposit_date', '>=', $from);
            if ($to) $depInvQuery->whereDate('deposit_date', '<=', $to);
            if ($q !== '') {
                $depInvQuery->whereHas('investor', fn ($i) => $i->where('name', 'like', "%{$q}%"));
            }
            $investorDeposits = $depInvQuery->get();

            $data = compact('investors', 'investorDeposits');
        }

        if ($tab === 'clearance') {
            $clQuery = JobOrder::with('customer')->orderByDesc('id');
            if ($from) $clQuery->whereDate('order_date', '>=', $from);
            if ($to) $clQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $clQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('bl_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $clearanceOrders = $clQuery->get();
            $data = compact('clearanceOrders');
        }

        if ($tab === 'transport') {
            $trQuery = \App\Models\Transport::with(['vehicle', 'jobOrder.customer'])->orderByDesc('trip_date');
            if ($from) $trQuery->whereDate('trip_date', '>=', $from);
            if ($to) $trQuery->whereDate('trip_date', '<=', $to);
            if ($q !== '') {
                $trQuery->where(function ($w) use ($q) {
                    $w->where('trip_no', 'like', "%{$q}%")
                        ->orWhere('transport_name', 'like', "%{$q}%")
                        ->orWhere('from_location', 'like', "%{$q}%")
                        ->orWhere('to_location', 'like', "%{$q}%");
                });
            }
            $transportRows = $trQuery->get();
            $data = compact('transportRows');
        }

        if ($tab === 'port') {
            $ptQuery = \App\Models\PortEntry::with(['shippingLine', 'jobOrder.customer'])->orderByDesc('entry_date');
            if ($from) $ptQuery->whereDate('entry_date', '>=', $from);
            if ($to) $ptQuery->whereDate('entry_date', '<=', $to);
            if ($q !== '') {
                $ptQuery->where(function ($w) use ($q) {
                    $w->where('entry_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhere('port_name', 'like', "%{$q}%");
                });
            }
            $portRows = $ptQuery->get();
            $data = compact('portRows');
        }

        return view('reports.index', array_merge([
            'tab' => $tab,
            'investorDeposits' => collect(),
            'tabs' => [
                'deposits' => 'Security Deposits',
                'customers' => 'Customer Ledger',
                'jobs' => 'Job Order Profit / Loss',
                'expenses' => 'Expenses',
                'salary' => 'Staff Salary',
                'investors' => 'Investors',
                'clearance' => 'DO & Clearance',
                'transport' => 'Transport',
                'port' => 'Port Charges',
            ],
        ], $data));
    }
}
