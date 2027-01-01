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
    private const LEDGER_TABS = [
        'transport' => 'Transport Ledger',
        'investors' => 'Investor Ledger',
        'insurance' => 'Insurance Ledger',
        'customers' => 'Customer Ledger',
        'shipping_lines' => 'Shipping Lines Ledger',
    ];

    private const REPORT_TABS = [
        'activity' => 'All-in-One Activity',
        'sheet' => 'Tracking Sheet',
        'loading' => 'Loading Report',
        'gate_out' => 'Gate Out & Pending',
        'custom_expenses' => 'Custom Expenses (A/O, P/A, D/C)',
        'deposits' => 'Security Deposits',
        'jobs' => 'Job Order Profit / Loss',
        'expenses' => 'Expenses',
        'staff_payments' => 'Staff Payments',
        'clearance' => 'DO & Clearance',
        'port' => 'Port Charges',
    ];

    public function index(Request $request)
    {
        $tab = (string) $request->query('tab', 'deposits');
        if (array_key_exists($tab, self::LEDGER_TABS)) {
            return redirect()->route('ledgers', $request->query());
        }
        if (! array_key_exists($tab, self::REPORT_TABS)) {
            $tab = 'deposits';
        }

        $data = $this->buildTabData($request, $tab);

        return view('reports.index', array_merge([
            'tab' => $tab,
            'investorDeposits' => collect(),
            'tabs' => self::REPORT_TABS,
            'baseRoute' => 'reports',
            'pageTitle' => 'Reports',
            'pageSubtitle' => 'Security deposits, job order profit/loss, expenses, staff payments aur port charges ki reports.',
        ], $data));
    }

    public function ledgers(Request $request)
    {
        $tab = (string) $request->query('tab', 'transport');
        if (! array_key_exists($tab, self::LEDGER_TABS)) {
            $tab = 'transport';
        }

        $data = $this->buildTabData($request, $tab);

        return view('reports.index', array_merge([
            'tab' => $tab,
            'investorDeposits' => collect(),
            'tabs' => self::LEDGER_TABS,
            'baseRoute' => 'ledgers',
            'pageTitle' => 'Ledgers',
            'pageSubtitle' => 'Transport, Investor, Insurance, Customer aur Shipping Lines ke alag ledgers.',
        ], $data));
    }

    private function buildTabData(Request $request, string $tab): array
    {
        $data = [];
        $q = trim((string) $request->query('q', ''));
        $from = $request->query('from');
        $to = $request->query('to');

        if ($tab === 'custom_expenses') {
            $ceQuery = JobOrder::with('customer')
                ->where('status', '!=', 'cancelled')
                ->where(function ($w) {
                    $w->where('custom_expense', '>', 0)
                        ->orWhere('custom_expense_ao', '>', 0)
                        ->orWhere('custom_expense_pa', '>', 0)
                        ->orWhere('custom_expense_dc', '>', 0)
                        ->orWhere('custom_expense_other', '>', 0);
                })
                ->orderByDesc('id');
            if ($from) $ceQuery->whereDate('order_date', '>=', $from);
            if ($to) $ceQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $ceQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $customExpenseOrders = $ceQuery->get();
            $data = compact('customExpenseOrders');
        }

        if ($tab === 'loading') {
            $ldQuery = JobOrder::with(['customer', 'transports' => fn ($t) => $t->with('vehicle')->orderBy('id'), 'portEntries' => fn ($p) => $p->orderBy('id')])
                ->where('status', '!=', 'cancelled')
                ->where(function ($w) {
                    $w->whereNotNull('delivery_date')
                        ->orWhere('status', 'completed')
                        ->orWhereHas('transports', fn ($t) => $t->where('status', 'gate_out'));
                })
                ->orderByDesc('id');
            if ($request->filled('customer_id')) $ldQuery->where('customer_id', $request->customer_id);
            if ($from) $ldQuery->whereDate('order_date', '>=', $from);
            if ($to) $ldQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $ldQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhere('marka', 'like', "%{$q}%")
                        ->orWhere('border_agent', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('portEntries', fn ($p) => $p->where('container_no', 'like', "%{$q}%"))
                        ->orWhereHas('transports', fn ($t) => $t->where('driver_name', 'like', "%{$q}%")
                            ->orWhere('driver_phone', 'like', "%{$q}%")
                            ->orWhere('transport_name', 'like', "%{$q}%")
                            ->orWhereHas('vehicle', fn ($v) => $v->where('vehicle_no', 'like', "%{$q}%")));
                });
            }
            $loadingOrders = $ldQuery->get();
            $data = compact('loadingOrders');
        }

        if ($tab === 'sheet') {
            $shQuery = JobOrder::with(['customer', 'transports', 'deposits.shippingLine'])
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('id');
            if ($from) $shQuery->whereDate('order_date', '>=', $from);
            if ($to) $shQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $shQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('bl_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $sheetOrders = $shQuery->get();
            $data = compact('sheetOrders');
        }

        if ($tab === 'gate_out') {
            $goQuery = JobOrder::with(['customer', 'transports', 'portEntries'])
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('id');
            if ($request->filled('customer_id')) {
                $goQuery->where('customer_id', $request->customer_id);
            }
            if ($from) $goQuery->whereDate('order_date', '>=', $from);
            if ($to) $goQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $goQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('bl_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $allGo = $goQuery->get();
            $goStatus = $request->query('go_status', 'all');
            $gatedOutOrders = collect();
            $remainingOrders = collect();
            foreach ($allGo as $o) {
                $cList = array_values(array_filter(array_map('trim', explode(',', (string) $o->container_no))));
                $trList = $o->transports->values();
                $subCount = max(1, count($cList), $trList->count());
                for ($idx = 0; $idx < $subCount; $idx++) {
                    $tr = $trList->get($idx);
                    $rowContainer = $cList[$idx] ?? '';
                    if ($rowContainer === '' && $tr && preg_match('/Container:\s*([^|]+)/i', (string) $tr->notes, $cm)) {
                        $rowContainer = trim($cm[1]);
                    }
                    $isFuture = $tr?->trip_date && \Illuminate\Support\Carbon::parse($tr->trip_date)->isFuture();
                    $isOut = ($tr && $tr->status === 'gate_out' && ! $isFuture) || (! $tr && (! empty($o->delivery_date) || $o->status === 'completed'));
                    $row = (object) [
                        'order' => $o,
                        'transport' => $tr,
                        'container_no' => $rowContainer ?: ($o->container_no ?: '-'),
                        'vehicle_no' => $tr?->vehicle?->vehicle_no ?: '-',
                        'gate_out_date' => $isOut ? ($tr?->trip_date ?: $o->delivery_date) : null,
                    ];
                    if ($isOut) {
                        if ($goStatus !== 'pending') {
                            $gatedOutOrders->push($row);
                        }
                    } else {
                        if ($goStatus !== 'gated_out') {
                            $remainingOrders->push($row);
                        }
                    }
                }
            }
            $customers = Customer::orderBy('name')->get(['id', 'name']);
            $selectedCustomer = $request->filled('customer_id') ? Customer::find($request->customer_id) : null;
            $data = compact('gatedOutOrders', 'remainingOrders', 'customers', 'selectedCustomer', 'goStatus');
        }

        if ($tab === 'activity') {
            $actQuery = JobOrder::with(['customer', 'transports.vehicle', 'portEntries', 'expenses', 'deposits'])
                ->orderByDesc('id');
            if ($from) $actQuery->whereDate('order_date', '>=', $from);
            if ($to) $actQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $actQuery->where(function ($w) use ($q) {
                    $w->where('order_no', 'like', "%{$q}%")
                        ->orWhere('bl_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhere('gd_no', 'like', "%{$q}%")
                        ->orWhere('insurance_company', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $activityOrders = $actQuery->get();
            $data = compact('activityOrders');
        }

        if ($tab === 'insurance') {
            $insQuery = JobOrder::with('customer')
                ->where(function ($w) {
                    $w->whereNotNull('insurance_company')->where('insurance_company', '!=', '')
                        ->orWhere('insurance', '>', 0);
                })
                ->orderByDesc('order_date');
            if ($from) $insQuery->whereDate('order_date', '>=', $from);
            if ($to) $insQuery->whereDate('order_date', '<=', $to);
            if ($q !== '') {
                $insQuery->where(function ($w) use ($q) {
                    $w->where('insurance_company', 'like', "%{$q}%")
                        ->orWhere('order_no', 'like', "%{$q}%")
                        ->orWhere('gd_no', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
                });
            }
            $insuranceOrders = $insQuery->get();
            $insuranceByCompany = $insuranceOrders->groupBy(fn ($o) => $o->insurance_company ?: 'Unspecified')->map(function ($group, $company) {
                return [
                    'company' => $company,
                    'jobs' => $group->count(),
                    'assessable_value' => (float) $group->sum('assessable_value'),
                    'total_insurance' => (float) $group->sum(fn ($o) => (float) ($o->insurance ?? 0) > 0 ? (float) $o->insurance : (float) ($o->duty ?? 0)),
                    'total_duty' => (float) $group->sum('duty'),
                    'total_commission' => (float) $group->sum('insurance_commission_amount'),
                ];
            })->sortByDesc('total_commission')->values();
            $data = compact('insuranceOrders', 'insuranceByCompany');
        }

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

        if ($tab === 'shipping_lines') {
            $slQuery = SecurityDeposit::with(['shippingLine', 'jobOrder.customer'])
                ->orderByDesc('deposit_date')->orderByDesc('id');
            if ($request->filled('shipping_line_id')) {
                $slQuery->where('shipping_line_id', $request->shipping_line_id);
            }
            if ($from) $slQuery->whereDate('deposit_date', '>=', $from);
            if ($to) $slQuery->whereDate('deposit_date', '<=', $to);
            if ($q !== '') {
                $slQuery->where(function ($w) use ($q) {
                    $w->where('deposit_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhereHas('shippingLine', fn ($s) => $s->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('jobOrder', fn ($j) => $j->where('order_no', 'like', "%{$q}%"));
                });
            }
            $shippingLineDeposits = $slQuery->get();
            $data = compact('shippingLineDeposits');
        }

        if ($tab === 'customers') {
            $custQuery = Customer::query()
                ->with(['jobOrders' => fn ($jq) => $jq->where('status', '!=', 'cancelled')->orderByDesc('id')->select('id', 'customer_id', 'order_no', 'bl_no', 'no_of_packages', 'total_amount', 'bill_data')])
                ->withSum(['jobOrders as billed' => fn ($jq) => $jq->where('status', '!=', 'cancelled')], 'total_amount')
                ->withSum('payments as received', 'amount')
                ->withSum(['vouchers as voucher_received' => fn ($vq) => $vq->where('type', 'receipt')], 'amount')
                ->withSum(['vouchers as voucher_paid' => fn ($vq) => $vq->where('type', 'payment')], 'amount')
                ->orderBy('name');
            if ($q !== '') {
                $custQuery->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('company', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            }
            $customers = $custQuery->get()->each(function ($c) {
                $ob = (float) ($c->opening_balance ?? 0);
                $c->billed = (float) ($c->billed ?? 0) + (float) ($c->voucher_paid ?? 0) + ($ob > 0 ? $ob : 0);
                $c->received = (float) ($c->received ?? 0) + (float) ($c->voucher_received ?? 0) + ($ob < 0 ? abs($ob) : 0);
            });

            $ledgerCustomer = null;
            $ledgerEntries = collect();
            $ledgerTotals = ['totalDebit' => 0.0, 'totalCredit' => 0.0, 'balance' => 0.0];

            if ($request->filled('customer_id')) {
                $ledgerCustomer = Customer::find($request->customer_id);
            }

            if ($ledgerCustomer) {
                $entries = collect();
                $custOb = (float) ($ledgerCustomer->opening_balance ?? 0);
                if ($custOb != 0.0) {
                    $entries->push([
                        'date' => $ledgerCustomer->created_at?->toDateString() ?? now()->toDateString(),
                        'doc' => 'OB',
                        'particulars' => 'Opening Balance',
                        'debit' => $custOb > 0 ? $custOb : 0.0,
                        'credit' => $custOb < 0 ? abs($custOb) : 0.0,
                        'edit_url' => route('customers.edit', $ledgerCustomer),
                        'print_url' => null,
                    ]);
                }

                foreach ($ledgerCustomer->jobOrders()->orderBy('order_date')->orderBy('id')->get() as $order) {
                    if ($order->status === 'cancelled') {
                        continue;
                    }
                    $billGrand = (float) ($order->bill_data['grand_total'] ?? 0);
                    $billedAmt = $billGrand > 0 ? $billGrand : (float) $order->total_amount;
                    if ($billedAmt <= 0) {
                        continue;
                    }
                    $entries->push([
                        'date' => ! empty($order->bill_data['bill_date']) ? $order->bill_data['bill_date'] : $order->order_date,
                        'doc' => $order->order_no,
                        'bl_no' => $order->bl_no ?: '-',
                        'pkgs' => $order->no_of_packages ?: '-',
                        'particulars' => 'Job Order – ' . \Illuminate\Support\Str::limit($order->description, 60),
                        'debit' => $billedAmt,
                        'credit' => 0.0,
                        'edit_url' => route('job-orders.edit', $order),
                        'print_url' => route('job-orders.print', $order),
                    ]);
                }

                foreach ($ledgerCustomer->payments()->with('jobOrder')->orderBy('payment_date')->orderBy('id')->get() as $payment) {
                    $entries->push([
                        'date' => $payment->payment_date,
                        'doc' => $payment->jobOrder->order_no ?? 'Payment',
                        'bl_no' => $payment->jobOrder?->bl_no ?: '-',
                        'pkgs' => $payment->jobOrder?->no_of_packages ?: '-',
                        'particulars' => 'Payment Received – ' . $payment->method . ($payment->reference ? ' – ' . $payment->reference : ''),
                        'debit' => 0.0,
                        'credit' => (float) $payment->amount,
                        'edit_url' => $payment->jobOrder ? route('job-orders.show', $payment->jobOrder) : route('customers.show', $ledgerCustomer),
                        'print_url' => null,
                    ]);
                }

                foreach (Voucher::with('jobOrder')->where('customer_id', $ledgerCustomer->id)->orderBy('voucher_date')->orderBy('id')->get() as $voucher) {
                    $entries->push([
                        'date' => $voucher->voucher_date,
                        'doc' => $voucher->voucher_no,
                        'bl_no' => $voucher->jobOrder?->bl_no ?: '-',
                        'pkgs' => $voucher->jobOrder?->no_of_packages ?: '-',
                        'particulars' => Voucher::typeLabel($voucher->type) . ($voucher->description ? ' – ' . $voucher->description : ''),
                        'debit' => $voucher->type === 'payment' ? (float) $voucher->amount : 0.0,
                        'credit' => $voucher->type === 'receipt' ? (float) $voucher->amount : 0.0,
                        'edit_url' => route('vouchers.edit', $voucher),
                        'print_url' => route('vouchers.print', $voucher),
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
            $jobQuery = JobOrder::with(['customer', 'transports', 'portEntries', 'expenses', 'vouchers', 'deposits.investor'])
                ->orderByDesc('order_date')->orderByDesc('id');
            if ($request->filled('customer_id')) $jobQuery->where('customer_id', $request->customer_id);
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
            $investorId = $request->query('investor_id');
            $invQuery = Investor::with(['transactions' => function ($t) use ($from, $to) {
                if ($from) $t->whereDate('txn_date', '>=', $from);
                if ($to) $t->whereDate('txn_date', '<=', $to);
                $t->orderByDesc('txn_date')->orderByDesc('id');
            }])->orderBy('name');
            if ($investorId) {
                $invQuery->where('id', $investorId);
            }
            if ($q !== '') {
                $invQuery->where('name', 'like', "%{$q}%");
            }
            $investors = $invQuery->get();

            $depInvQuery = SecurityDeposit::with(['investor', 'shippingLine', 'jobOrder'])
                ->where('paid_by', 'investor')
                ->whereNotNull('investor_id')
                ->orderByDesc('deposit_date');
            if ($investorId) $depInvQuery->where('investor_id', $investorId);
            if ($from) $depInvQuery->whereDate('deposit_date', '>=', $from);
            if ($to) $depInvQuery->whereDate('deposit_date', '<=', $to);
            if ($q !== '') {
                $depInvQuery->where(function ($w) use ($q) {
                    $w->where('deposit_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhereHas('investor', fn ($i) => $i->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('jobOrder', fn ($j) => $j->where('order_no', 'like', "%{$q}%"));
                });
            }
            $investorDeposits = $depInvQuery->get();

            $txnInvQuery = \App\Models\InvestorTransaction::with('investor')
                ->orderByDesc('txn_date')
                ->orderByDesc('id');
            if ($investorId) $txnInvQuery->where('investor_id', $investorId);
            if ($from) $txnInvQuery->whereDate('txn_date', '>=', $from);
            if ($to) $txnInvQuery->whereDate('txn_date', '<=', $to);
            if ($q !== '') {
                $txnInvQuery->where(function ($w) use ($q) {
                    $w->where('notes', 'like', "%{$q}%")
                        ->orWhereHas('investor', fn ($i) => $i->where('name', 'like', "%{$q}%"));
                });
            }
            $investorTransactions = $txnInvQuery->get();

            $data = compact('investors', 'investorDeposits', 'investorTransactions');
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
            $trQuery = \App\Models\Transport::with(['vehicle', 'jobOrder.customer'])
                ->whereRaw('(COALESCE(fare_amount, 0) + COALESCE(diesel_amount, 0) + COALESCE(other_expense, 0)) > 0')
                ->orderByDesc('trip_date');
            if ($request->filled('transport_name')) {
                $transportName = strtolower(trim((string) $request->query('transport_name')));
                $trQuery->whereRaw('LOWER(TRIM(transport_name)) = ?', [$transportName]);
            }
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

            $allNamedTransports = \App\Models\Transport::whereNotNull('transport_name')
                ->whereRaw("TRIM(transport_name) != ''")
                ->get();
            $openingByCompany = $allNamedTransports
                ->groupBy(fn ($t) => strtolower(trim((string) $t->transport_name)))
                ->map(fn ($grp) => (float) $grp->sum('opening_balance'));
            $openingDatesByCompany = $allNamedTransports
                ->groupBy(fn ($t) => strtolower(trim((string) $t->transport_name)))
                ->map(fn ($grp) => $grp->first()?->created_at?->toDateString());
            $displayNamesByNorm = $allNamedTransports
                ->groupBy(fn ($t) => strtolower(trim((string) $t->transport_name)))
                ->map(fn ($grp) => trim((string) $grp->first()->transport_name));

            $transportNames = $transportRows->pluck('transport_name')->filter()->map(fn ($n) => strtolower(trim($n)));
            if ($request->filled('transport_name')) {
                $transportNames->push(strtolower(trim((string) $request->query('transport_name'))));
            } else {
                foreach ($openingByCompany as $normKey => $obVal) {
                    if ($obVal != 0.0) {
                        $transportNames->push($normKey);
                    }
                }
            }
            $transportNames = $transportNames->unique()->values();

            $transportVouchers = Voucher::with(['jobOrder', 'account'])
                ->where('type', 'payment')
                ->where(function ($w) use ($transportNames) {
                    foreach ($transportNames as $tn) {
                        $w->orWhereRaw('LOWER(TRIM(party)) = ?', [$tn]);
                    }
                })
                ->when($transportNames->isEmpty(), fn ($w) => $w->whereRaw('1 = 0'))
                ->orderByDesc('voucher_date')
                ->orderByDesc('id')
                ->get();

            // Allocate each company's paid vouchers across its trips (highest cost / oldest first)
            // so a single company voucher isn't duplicated onto every trip row or showing negative balances on PKR 0 trips.
            $remainingByCompany = [];
            foreach ($transportNames as $tn) {
                $remainingByCompany[$tn] = (float) $transportVouchers
                    ->filter(fn ($v) => strtolower(trim((string) $v->party)) === $tn)
                    ->unique('id')
                    ->sum('amount');
            }

            $transportRows->sortByDesc(fn ($t) => (float) $t->totalCost())->each(function ($tr) use (&$remainingByCompany) {
                $tName = strtolower(trim((string) $tr->transport_name));
                $trTotal = (float) $tr->totalCost();
                $pool = ($tName !== '' && isset($remainingByCompany[$tName])) ? $remainingByCompany[$tName] : 0.0;

                if ($trTotal > 0 && $pool > 0) {
                    $allocated = min($trTotal, $pool);
                    $remainingByCompany[$tName] -= $allocated;
                } else {
                    $allocated = 0.0;
                }

                $tr->paid_amount = $allocated;
                $tr->balance_amount = $trTotal - $allocated;
                $tr->payment_status = $trTotal > 0 && $allocated >= $trTotal
                    ? 'completed'
                    : ($allocated > 0 ? 'partial' : 'pending');
            });

            $rowsByNorm = $transportRows->groupBy(fn ($t) => $t->transport_name ? strtolower(trim((string) $t->transport_name)) : 'direct / unassigned');
            $companyKeys = $rowsByNorm->keys();
            if (! $request->filled('transport_name')) {
                foreach ($openingByCompany as $normKey => $obVal) {
                    if ($obVal != 0.0 && ! $companyKeys->contains($normKey)) {
                        $companyKeys->push($normKey);
                    }
                }
            } else {
                $selKey = strtolower(trim((string) $request->query('transport_name')));
                if (! $companyKeys->contains($selKey) && (isset($openingByCompany[$selKey]) || $transportVouchers->isNotEmpty())) {
                    $companyKeys->push($selKey);
                }
            }

            $transportByCompany = $companyKeys->unique()->map(function ($normName) use ($rowsByNorm, $transportVouchers, $openingByCompany, $displayNamesByNorm) {
                $group = $rowsByNorm->get($normName, collect());
                $name = $normName === 'direct / unassigned'
                    ? 'Direct / Unassigned'
                    : ($group->first()?->transport_name ?: ($displayNamesByNorm[$normName] ?? $normName));
                $matched = $normName !== 'direct / unassigned'
                    ? $transportVouchers->filter(fn ($v) => strtolower(trim((string) $v->party)) === $normName)->unique('id')
                    : collect();
                $opening = $normName !== 'direct / unassigned' ? (float) ($openingByCompany[$normName] ?? 0) : 0.0;
                $total = $opening + (float) $group->sum(fn ($t) => $t->totalCost());
                $paid = (float) $matched->sum('amount');
                $balance = $total - $paid;
                return [
                    'name' => $name,
                    'trips' => $group->count(),
                    'fare' => (float) $group->sum('fare_amount'),
                    'diesel' => (float) $group->sum('diesel_amount'),
                    'other' => (float) $group->sum('other_expense'),
                    'opening' => $opening,
                    'total' => $total,
                    'paid' => $paid,
                    'balance' => $balance,
                    'job_order_id' => $group->first()?->job_order_id,
                    'payment_status' => $total > 0 && $paid >= $total
                        ? 'completed'
                        : ($paid > 0 ? 'partial' : 'pending'),
                ];
            })->sortByDesc('total')->values();

            $selectedTransporter = $request->filled('transport_name')
                ? trim((string) $request->query('transport_name'))
                : null;
            $transportLedgerEntries = collect();
            $transportLedgerTotals = ['totalDebit' => 0.0, 'totalCredit' => 0.0, 'balance' => 0.0];

            if ($selectedTransporter) {
                $entries = collect();
                $selNorm = strtolower(trim($selectedTransporter));
                $trOb = (float) ($openingByCompany[$selNorm] ?? 0);
                if ($trOb != 0.0) {
                    $entries->push([
                        'date' => $openingDatesByCompany[$selNorm] ?? null,
                        'sort_order' => -1,
                        'doc' => 'OB',
                        'type' => 'opening',
                        'particulars' => 'Opening Balance',
                        'debit' => $trOb > 0 ? $trOb : 0.0,
                        'credit' => $trOb < 0 ? abs($trOb) : 0.0,
                        'edit_url' => null,
                        'print_url' => null,
                    ]);
                }

                foreach ($transportRows as $tr) {
                    $routeParts = array_filter([$tr->from_location, $tr->to_location]);
                    $routeText = ! empty($routeParts) ? implode(' → ', $routeParts) : 'Trip';
                    $details = [$routeText];
                    if ($tr->vehicle?->vehicle_no) {
                        $details[] = 'Vehicle: ' . $tr->vehicle->vehicle_no;
                    }
                    if ($tr->jobOrder?->order_no) {
                        $details[] = 'Job: ' . $tr->jobOrder->order_no;
                    }
                    if ($tr->driver_name && $tr->driver_name !== 'TBD') {
                        $details[] = 'Driver: ' . $tr->driver_name;
                    }
                    $entries->push([
                        'date' => $tr->trip_date,
                        'sort_order' => 0,
                        'doc' => $tr->trip_no,
                        'type' => 'trip',
                        'particulars' => implode(' | ', $details),
                        'debit' => (float) $tr->totalCost(),
                        'credit' => 0.0,
                        'edit_url' => route('transport.edit', $tr),
                        'print_url' => route('transport.print', $tr),
                    ]);
                }

                foreach ($transportVouchers->unique('id') as $v) {
                    $parts = ['Payment Voucher – ' . ($v->payment_method ?: 'Payment')];
                    if ($v->account?->title) {
                        $parts[] = '(' . $v->account->title . ')';
                    }
                    if ($v->reference) {
                        $parts[] = 'Ref: ' . $v->reference;
                    }
                    if ($v->jobOrder?->order_no) {
                        $parts[] = 'Job: ' . $v->jobOrder->order_no;
                    }
                    $entries->push([
                        'date' => $v->voucher_date,
                        'sort_order' => 1,
                        'doc' => $v->voucher_no,
                        'type' => 'voucher',
                        'particulars' => implode(' ', $parts),
                        'debit' => 0.0,
                        'credit' => (float) $v->amount,
                        'edit_url' => route('vouchers.edit', $v),
                        'print_url' => route('vouchers.print', $v),
                    ]);
                }

                $runningBalance = 0.0;
                $totalDebit = 0.0;
                $totalCredit = 0.0;
                $transportLedgerEntries = $entries
                    ->sortBy(fn ($e) => ($e['sort_order'] === -1 ? '0000-00-00' : ($e['date'] ? \Illuminate\Support\Carbon::parse($e['date'])->format('Y-m-d') : '9999-12-31')) . '-' . ($e['sort_order'] + 10) . '-' . $e['doc'])
                    ->values()
                    ->map(function ($e) use (&$runningBalance, &$totalDebit, &$totalCredit) {
                        $totalDebit += $e['debit'];
                        $totalCredit += $e['credit'];
                        $runningBalance += ($e['debit'] - $e['credit']);
                        $e['balance'] = $runningBalance;
                        return $e;
                    });

                $transportLedgerTotals = [
                    'totalDebit' => $totalDebit,
                    'totalCredit' => $totalCredit,
                    'balance' => $runningBalance,
                ];
            }

            $data = compact('transportRows', 'transportByCompany', 'transportVouchers', 'selectedTransporter', 'transportLedgerEntries', 'transportLedgerTotals');
        }

        if ($tab === 'staff_payments') {
            $staffList = Staff::with([
                'payments' => function ($p) use ($from, $to) {
                    $p->whereIn('type', ['daily', 'advance']);
                    if ($from) $p->whereDate('pay_date', '>=', $from);
                    if ($to) $p->whereDate('pay_date', '<=', $to);
                    $p->orderByDesc('pay_date')->orderByDesc('id');
                },
                'expenses' => function ($e) use ($from, $to) {
                    if ($from) $e->whereDate('expense_date', '>=', $from);
                    if ($to) $e->whereDate('expense_date', '<=', $to);
                },
            ])->orderBy('name');

            if ($q !== '') {
                $staffList->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('emp_no', 'like', "%{$q}%")
                        ->orWhere('designation', 'like', "%{$q}%");
                });
            }

            $staffPaymentMembers = $staffList->get();

            $assignedPaymentsQuery = \App\Models\StaffPayment::with('staff')
                ->whereIn('type', ['daily', 'advance'])
                ->orderByDesc('pay_date')
                ->orderByDesc('id');
            if ($from) $assignedPaymentsQuery->whereDate('pay_date', '>=', $from);
            if ($to) $assignedPaymentsQuery->whereDate('pay_date', '<=', $to);
            if ($q !== '') {
                $assignedPaymentsQuery->where(function ($w) use ($q) {
                    $w->where('notes', 'like', "%{$q}%")
                        ->orWhereHas('staff', fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('emp_no', 'like', "%{$q}%"));
                });
            }
            $assignedPayments = $assignedPaymentsQuery->get();

            $data = compact('staffPaymentMembers', 'assignedPayments');
        }

        if ($tab === 'port') {
            $ptQuery = \App\Models\PortEntry::with(['shippingLine', 'jobOrder.customer'])->orderByDesc('entry_date')->orderByDesc('id');
            if ($request->filled('customer_id')) {
                $ptQuery->whereHas('jobOrder', fn ($j) => $j->where('customer_id', $request->customer_id));
            }
            if ($from) $ptQuery->whereDate('entry_date', '>=', $from);
            if ($to) $ptQuery->whereDate('entry_date', '<=', $to);
            if ($q !== '') {
                $ptQuery->where(function ($w) use ($q) {
                    $w->where('entry_no', 'like', "%{$q}%")
                        ->orWhere('container_no', 'like', "%{$q}%")
                        ->orWhere('port_name', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhereHas('shippingLine', fn ($s) => $s->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('jobOrder', fn ($j) => $j->where('order_no', 'like', "%{$q}%")
                            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")));
                });
            }
            $portRows = $ptQuery->get();
            $data = compact('portRows');
        }

        return $data;
    }

    public function updateActivityStatus(Request $request)
    {
        $data = $request->validate([
            'job_order_id' => ['required', 'exists:job_orders,id'],
            'field' => ['required', 'in:doc_received,release_order_status,gd_status,do_status'],
            'value' => ['required', 'string', 'max:30'],
        ]);

        $job = JobOrder::findOrFail($data['job_order_id']);

        if ($data['field'] === 'doc_received') {
            $job->document_received_date = $data['value'] === 'received' ? now()->toDateString() : null;
        } elseif ($data['field'] === 'release_order_status') {
            $job->release_order_status = $data['value'];
            if ($data['value'] === 'cleared' && ! $job->release_order_date) {
                $job->release_order_date = now()->toDateString();
            }
        } elseif ($data['field'] === 'gd_status') {
            $job->gd_status = $data['value'];
        } elseif ($data['field'] === 'do_status') {
            $job->do_status = $data['value'];
            if ($data['value'] === 'received' && ! $job->do_payment_date) {
                $job->do_payment_date = now()->toDateString();
            }
        }

        $job->save();

        return back()->with('success', "Job {$job->order_no} status update ho gaya.");
    }
}
