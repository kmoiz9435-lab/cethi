@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <style>
        .tbl th.text-end { text-align: right !important; }
        .tbl th.text-center { text-align: center !important; }
    </style>
    <div class="page-head">
        <div>
            <h2>Reports</h2>
            <p>Security deposits, customer ledger, job order profit/loss, expenses, salary aur investors ki reports.</p>
        </div>
        <div class="head-actions no-print">
            <button type="button" class="btn btn-primary" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print Report</button>
        </div>
    </div>

    <div class="tabs no-print">
        @foreach($tabs as $key => $label)
            <a class="tab {{ $tab === $key ? 'active' : '' }}" href="{{ route('reports', ['tab' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card no-print" style="margin-bottom:16px">
        <div class="card-body">
            <form class="filter-bar" style="margin:0;flex-wrap:wrap" method="GET" action="{{ route('reports') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name / no...">
                @if($tab === 'customers')
                    <select name="customer_id">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="date" name="from" value="{{ request('from') }}" title="From Date">
                <input type="date" name="to" value="{{ request('to') }}" title="To Date">
                <button type="submit" class="btn btn-dark">Filter</button>
                @if(request('q') || request('from') || request('to') || request('customer_id'))
                    <a href="{{ route('reports', ['tab' => $tab]) }}" class="btn btn-outline">Reset</a>
                @endif
            </form>
        </div>
    </div>

    {{-- ============ SECURITY DEPOSITS ============ --}}
    @if($tab === 'deposits')
        @php
            $totDep = $deposits->sum('deposit_amount');
            $totRef = $deposits->sum('refund_amount');
            $totOut = $deposits->sum(fn ($d) => $d->outstanding());
            $totDed = $deposits->sum(fn ($d) => $d->deduction());
        @endphp
        <div class="stat-row">
            <div class="stat"><div class="label">Total Deposited</div><div class="value">{{ pkr($totDep) }}</div></div>
            <div class="stat"><div class="label">Refunded</div><div class="value v-green">{{ pkr($totRef) }}</div></div>
            <div class="stat"><div class="label">Outstanding</div><div class="value v-red">{{ pkr($totOut) }}</div></div>
            <div class="stat"><div class="label">Deducted</div><div class="value v-gold">{{ pkr($totDed) }}</div></div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'lines']) Shipping Line wise Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Shipping Line</th>
                            <th class="text-center">Containers</th>
                            <th class="text-center">Pending / Partial</th>
                            <th class="text-end">Deposited</th>
                            <th class="text-end">Refunded</th>
                            <th class="text-end">Outstanding</th>
                            <th class="text-end">Deducted</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($byLine as $row)
                            <tr>
                                <td class="strong">{{ $row['name'] }}</td>
                                <td class="text-center">{{ $row['count'] }}</td>
                                <td class="text-center">{{ $row['pending_count'] }}</td>
                                <td class="text-end num">{{ pkr($row['deposited']) }}</td>
                                <td class="text-end num v-green">{{ pkr($row['refunded']) }}</td>
                                <td class="text-end num strong {{ $row['outstanding'] > 0 ? 'v-red' : '' }}">{{ pkr($row['outstanding']) }}</td>
                                <td class="text-end num v-gold">{{ pkr($row['deducted']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Koi deposit record nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($byLine->count())
                            <tfoot>
                            <tr>
                                <td colspan="3">Total</td>
                                <td class="text-end num">{{ pkr($totDep) }}</td>
                                <td class="text-end num">{{ pkr($totRef) }}</td>
                                <td class="text-end num">{{ pkr($totOut) }}</td>
                                <td class="text-end num">{{ pkr($totDed) }}</td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        @php
            $byInvestor = $deposits->where('paid_by', 'investor')->whereNotNull('investor_id')->groupBy('investor_id');
        @endphp
        @if($byInvestor->count())
            <div class="card" style="margin-bottom:16px">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'investors']) Investor wise Security Deposits</div></div>
                <div class="card-body table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Investor</th>
                            <th class="text-center">Deposits</th>
                            <th class="text-end">Total Paid</th>
                            <th class="text-end">Commission</th>
                            <th class="text-end">Refunded</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($byInvestor as $group)
                            @php $inv = $group->first()->investor; @endphp
                            <tr>
                                <td><a class="link" href="{{ route('investors.show', $inv) }}">{{ $inv->name ?? 'Investor' }}</a></td>
                                <td class="text-center">{{ $group->count() }}</td>
                                <td class="text-end num">{{ pkr($group->sum('deposit_amount')) }}</td>
                                <td class="text-end num">{{ pkr($group->sum('investor_commission_amount')) }}</td>
                                <td class="text-end num" style="color:#059669">{{ pkr($group->sum('refund_amount')) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'deposits']) Outstanding Deposits (Pending / Partial)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Deposit No.</th>
                            <th>Shipping Line</th>
                            <th>Container</th>
                            <th>Customer</th>
                            <th class="text-end">Deposit</th>
                            <th>Deposit Date</th>
                            <th>Empty Return</th>
                            <th class="text-end">Outstanding</th>
                            <th>Status</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($open as $d)
                            <tr>
                                <td><a class="link" href="{{ route('deposits.show', $d) }}">{{ $d->deposit_no }}</a></td>
                                <td>{{ $d->shippingLine->name ?? '-' }}</td>
                                <td class="strong">{{ $d->container_no }}</td>
                                <td>{{ $d->jobOrder->customer->name ?? '-' }}</td>
                                <td class="text-end num">{{ pkr($d->deposit_amount) }}</td>
                                <td class="nowrap">{{ fmt_date($d->deposit_date) }}</td>
                                <td class="nowrap">{{ $d->empty_return_date ? fmt_date($d->empty_return_date) : '-' }}</td>
                                <td class="text-end num strong v-red">{{ pkr($d->outstanding()) }}</td>
                                <td>{!! status_badge($d->status) !!}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('deposits.print', $d) }}" target="_blank">@include('partials.icon', ['name' => 'print']) Invoice</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Zabardast! Koi deposit pending nahi hai.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ CUSTOMERS ============ --}}
    @if($tab === 'customers')
        @if($ledgerCustomer)
            <div class="card" style="margin-bottom:16px">
                <div class="card-head">
                    <div class="card-title">@include('partials.icon', ['name' => 'customers']) {{ $ledgerCustomer->name }} – Customer Ledger</div>
                    <a class="btn btn-outline btn-sm no-print" href="{{ route('reports', ['tab' => 'customers']) }}">Clear</a>
                </div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Doc No.</th>
                                <th>Particulars</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Credit</th>
                                <th class="text-end">Balance</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($ledgerEntries as $entry)
                                <tr>
                                    <td class="muted">{{ $loop->iteration }}</td>
                                    <td class="nowrap">{{ fmt_date($entry['date']) }}</td>
                                    <td class="strong nowrap">{{ $entry['doc'] }}</td>
                                    <td>{{ $entry['particulars'] }}</td>
                                    <td class="text-end num">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}</td>
                                    <td class="text-end num v-green">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}</td>
                                    <td class="text-end num strong {{ $entry['balance'] > 0 ? 'v-red' : ($entry['balance'] < 0 ? 'v-blue' : '') }}">{{ number_format($entry['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="empty-row">Is customer ke liye koi ledger entry nahi.</td></tr>
                            @endforelse
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="4" class="text-end strong">Totals</td>
                                <td class="text-end num strong">{{ number_format($ledgerTotals['totalDebit'], 2) }}</td>
                                <td class="text-end num strong">{{ number_format($ledgerTotals['totalCredit'], 2) }}</td>
                                <td class="text-end num strong {{ $ledgerTotals['balance'] > 0 ? 'v-red' : ($ledgerTotals['balance'] < 0 ? 'v-blue' : '') }}">{{ number_format($ledgerTotals['balance'], 2) }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endif
        @php $tb = $customers->sum('billed'); $tr = $customers->sum('received'); @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'customers']) Customer Ledger Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Company</th>
                            <th>Phone</th>
                            <th class="text-end">Billed</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Balance</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($customers as $c)
                            @php $bal = (float) $c->billed - (float) $c->received; @endphp
                            <tr>
                                <td><a class="link" href="{{ route('customers.show', $c) }}">{{ $c->name }}</a></td>
                                <td>{{ $c->company ?: '-' }}</td>
                                <td>{{ $c->phone ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($c->billed) }}</td>
                                <td class="text-end num v-green">{{ pkr($c->received) }}</td>
                                <td class="text-end num strong {{ $bal > 0 ? 'v-red' : ($bal < 0 ? 'v-blue' : '') }}">{{ pkr($bal) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('reports', ['tab' => 'customers', 'customer_id' => $c->id]) }}">Ledger</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Koi customer nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($customers->count())
                            <tfoot>
                            <tr>
                                <td colspan="3">Total</td>
                                <td class="text-end num">{{ pkr($tb) }}</td>
                                <td class="text-end num">{{ pkr($tr) }}</td>
                                <td class="text-end num">{{ pkr($tb - $tr) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ JOB ORDERS PROFIT / LOSS ============ --}}
    @if($tab === 'jobs')
        @php
            $rRev = 0; $rTrans = 0; $rPort = 0; $rExp = 0; $rProfit = 0;
        @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) Job Order wise Profit / Loss</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Customer</th>
                            <th>Description</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Transport</th>
                            <th class="text-end">Port</th>
                            <th class="text-end">Expenses</th>
                            <th class="text-end">Profit / Loss</th>
                            <th>Status</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($orders as $o)
                            @php
                                $tCost = $o->transports->where('status', '!=', 'cancelled')->sum(fn ($t) => (float) $t->fare_amount + (float) $t->diesel_amount + (float) $t->other_expense);
                                $pCost = (float) $o->portEntries->sum('charges');
                                $eCost = (float) $o->expenses->sum('amount');
                                $profit = $o->status === 'cancelled' ? 0 : ((float) $o->total_amount - $tCost - $pCost - $eCost);
                                if ($o->status !== 'cancelled') {
                                    $rRev += (float) $o->total_amount; $rTrans += $tCost; $rPort += $pCost; $rExp += $eCost; $rProfit += $profit;
                                }
                            @endphp
                            <tr>
                                <td><a class="link" href="{{ route('job-orders.show', $o) }}">{{ $o->order_no }}</a></td>
                                <td>{{ $o->customer->name ?? '-' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($o->description, 26) }}</td>
                                <td class="text-end num">{{ pkr($o->total_amount) }}</td>
                                <td class="text-end num">{{ pkr($tCost) }}</td>
                                <td class="text-end num">{{ pkr($pCost) }}</td>
                                <td class="text-end num">{{ pkr($eCost) }}</td>
                                <td class="text-end num strong {{ $profit < 0 ? 'v-red' : 'v-green' }}">{{ pkr($profit) }}</td>
                                <td>{!! status_badge($o->status) !!}</td>
                                <td class="no-print" style="display:flex;gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $o) }}">View</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.bill', $o) }}" target="_blank">Bill</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.print', $o) }}" target="_blank">@include('partials.icon', ['name' => 'print']) Invoice</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi job order nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($orders->count())
                            <tfoot>
                            <tr>
                                <td colspan="3">Total (excluding cancelled)</td>
                                <td class="text-end num">{{ pkr($rRev) }}</td>
                                <td class="text-end num">{{ pkr($rTrans) }}</td>
                                <td class="text-end num">{{ pkr($rPort) }}</td>
                                <td class="text-end num">{{ pkr($rExp) }}</td>
                                <td class="text-end num {{ $rProfit < 0 ? 'v-red' : 'v-green' }}">{{ pkr($rProfit) }}</td>
                                <td></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
        <p class="muted small">Note: Sirf un expenses/port entries/transports ka kharcha count hota hai jo job order se link hain.</p>
    @endif

    {{-- ============ EXPENSES ============ --}}
    @if($tab === 'expenses')
        <div class="card no-print">
            <div class="card-body">
                <form class="filter-bar" style="margin:0" method="GET" action="{{ route('reports') }}">
                    <input type="hidden" name="tab" value="expenses">
                    <div class="field">
                        <label>From</label>
                        <input type="date" name="from" value="{{ $from }}">
                    </div>
                    <div class="field">
                        <label>To</label>
                        <input type="date" name="to" value="{{ $to }}">
                    </div>
                    <button class="btn btn-dark" type="submit">Filter</button>
                    @if($from || $to)
                        <a href="{{ route('reports', ['tab' => 'expenses']) }}" class="btn btn-outline">Reset</a>
                    @endif
                </form>
            </div>
        </div>
        <div class="two-col even">
            <div class="card">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'expenses']) Month wise Expenses</div></div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Month</th><th class="text-center">Entries</th><th class="text-end">Total</th><th class="no-print">Action</th></tr></thead>
                            <tbody>
                            @forelse($byMonth as $month => $row)
                                <tr>
                                    <td class="strong">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</td>
                                    <td class="text-center">{{ $row['count'] }}</td>
                                    <td class="text-end num">{{ pkr($row['total']) }}</td>
                                    <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('expenses.index') }}">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty-row">Koi expense nahi.</td></tr>
                            @endforelse
                            </tbody>
                            @if($byMonth->count())
                                <tfoot><tr><td colspan="2">Total</td><td class="text-end num">{{ pkr($expenses->sum('amount')) }}</td><td class="no-print"></td></tr></tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'chart']) Category wise Expenses</div></div>
                <div class="card-body p0">
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Category</th><th class="text-center">Entries</th><th class="text-end">Total</th><th class="no-print">Action</th></tr></thead>
                            <tbody>
                            @forelse($byCategory as $cat => $row)
                                <tr>
                                    <td class="strong">{{ $cat }}</td>
                                    <td class="text-center">{{ $row['count'] }}</td>
                                    <td class="text-end num">{{ pkr($row['total']) }}</td>
                                    <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('expenses.index', ['category' => $cat]) }}">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty-row">Koi expense nahi.</td></tr>
                            @endforelse
                            </tbody>
                            @if($byCategory->count())
                                <tfoot><tr><td colspan="2">Total</td><td class="text-end num">{{ pkr($expenses->sum('amount')) }}</td><td class="no-print"></td></tr></tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ SALARY ============ --}}
    @if($tab === 'salary')
        @php
            $tSalary = $staff->sum(fn ($s) => (float) $s->payments->where('type', 'salary')->sum('amount'));
            $tAdvance = $staff->sum(fn ($s) => (float) $s->payments->where('type', 'advance')->sum('amount'));
            $tBonus = $staff->sum(fn ($s) => (float) $s->payments->where('type', 'bonus')->sum('amount'));
        @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'staff']) Staff Salary Sheet</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Emp No.</th>
                            <th>Name</th>
                            <th>Designation</th>
                            <th class="text-end">Monthly Salary</th>
                            <th class="text-end">Salary Paid</th>
                            <th class="text-end">Advance</th>
                            <th class="text-end">Bonus</th>
                            <th class="text-end">Total Paid</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($staff as $s)
                            @php
                                $sp = (float) $s->payments->where('type', 'salary')->sum('amount');
                                $ap = (float) $s->payments->where('type', 'advance')->sum('amount');
                                $bp = (float) $s->payments->where('type', 'bonus')->sum('amount');
                            @endphp
                            <tr>
                                <td class="strong">{{ $s->emp_no }}</td>
                                <td><a class="link" href="{{ route('staff.show', $s) }}">{{ $s->name }}</a></td>
                                <td>{{ $s->designation ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($s->salary) }}</td>
                                <td class="text-end num">{{ pkr($sp) }}</td>
                                <td class="text-end num v-gold">{{ pkr($ap) }}</td>
                                <td class="text-end num v-purple">{{ pkr($bp) }}</td>
                                <td class="text-end num strong">{{ pkr($sp + $ap + $bp) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('staff.show', $s) }}">View / Pay</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi staff member nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($staff->count())
                            <tfoot>
                            <tr>
                                <td colspan="4">Total Paid</td>
                                <td class="text-end num">{{ pkr($tSalary) }}</td>
                                <td class="text-end num">{{ pkr($tAdvance) }}</td>
                                <td class="text-end num">{{ pkr($tBonus) }}</td>
                                <td class="text-end num">{{ pkr($tSalary + $tAdvance + $tBonus) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ INVESTORS ============ --}}
    @if($tab === 'investors')
        @php
            $iInv = 0; $iProfit = 0; $iWith = 0;
        @endphp
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'investors']) Investor Summary</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Investor</th>
                            <th>Phone</th>
                            <th style="text-align:right">Invested</th>
                            <th style="text-align:right">Commission Earned</th>
                            <th style="text-align:right">Profit Paid</th>
                            <th style="text-align:right">Withdrawn</th>
                            <th style="text-align:right">Net Capital</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($investors as $inv)
                            @php
                                $invAmt = (float) $inv->transactions->where('type', 'investment')->sum('amount');
                                $commAmt = (float) $investorDeposits->where('investor_id', $inv->id)->sum('investor_commission_amount');
                                $prAmt = (float) $inv->transactions->where('type', 'profit')->sum('amount');
                                $wdAmt = (float) $inv->transactions->where('type', 'withdrawal')->sum('amount');
                                $iInv += $invAmt; $iProfit += $prAmt; $iWith += $wdAmt;
                            @endphp
                            <tr>
                                <td><a class="link" href="{{ route('investors.show', $inv) }}">{{ $inv->name }}</a></td>
                                <td>{{ $inv->phone ?: '-' }}</td>
                                <td class="text-end num">{{ pkr($invAmt) }}</td>
                                <td class="text-end num" style="color:#0f766e;font-weight:700;">{{ pkr($commAmt) }}</td>
                                <td class="text-end num">{{ pkr($prAmt) }}</td>
                                <td class="text-end num">{{ pkr($wdAmt) }}</td>
                                <td class="text-end num strong">{{ pkr($invAmt - $wdAmt) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('investors.show', $inv) }}">View Ledger</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Koi investor nahi.</td></tr>
                        @endforelse
                        </tbody>
                        @if($investors->count())
                            <tfoot>
                            <tr>
                                <td colspan="2">Total</td>
                                <td class="text-end num">{{ pkr($iInv) }}</td>
                                <td class="text-end num" style="color:#0f766e;font-weight:700;">{{ pkr($investorDeposits->sum('investor_commission_amount')) }}</td>
                                <td class="text-end num">{{ pkr($iProfit) }}</td>
                                <td class="text-end num">{{ pkr($iWith) }}</td>
                                <td class="text-end num">{{ pkr($iInv - $iWith) }}</td>
                                <td class="no-print"></td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:16px">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'deposits']) Investor Deposit &amp; Commission Breakdown (Finance Details)</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Deposit No.</th>
                            <th>Investor</th>
                            <th>Job Order</th>
                            <th>Shipping Line</th>
                            <th>Deposit Date</th>
                            <th style="text-align:right">Invested (Deposit)</th>
                            <th style="text-align:center">Commission %</th>
                            <th style="text-align:right">Commission (PKR)</th>
                            <th>Collected By</th>
                            <th>Status</th>
                            <th class="no-print">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($investorDeposits as $dep)
                            <tr>
                                <td><a class="link" href="{{ route('deposits.show', $dep) }}">{{ $dep->deposit_no }}</a></td>
                                <td>{{ $dep->investor->name ?? '-' }}</td>
                                <td>
                                    @if($dep->jobOrder)
                                        <a class="link" href="{{ route('job-orders.show', $dep->jobOrder) }}">{{ $dep->jobOrder->order_no }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $dep->shippingLine->name ?? '-' }}</td>
                                <td>{{ fmt_date($dep->deposit_date) }}</td>
                                <td class="text-end num">{{ pkr($dep->deposit_amount) }}</td>
                                <td class="text-center">{{ number_format((float) $dep->investor_commission_pct, 2) }}%</td>
                                <td class="text-end num" style="color:#0f766e;font-weight:700;">{{ pkr($dep->investor_commission_amount) }}</td>
                                <td>{{ ($dep->refund_collected_by ?? 'office') === 'self_investor' ? 'Self Investor' : 'Office' }}</td>
                                <td>{!! status_badge($dep->status) !!}</td>
                                <td class="no-print" style="display:flex;gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('deposits.show', $dep) }}">View</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('deposits.print', $dep) }}" target="_blank">Invoice</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="empty-row">Koi investor deposit record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ DO & CLEARANCE ============ --}}
    @if($tab === 'clearance')
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'job']) DO &amp; Clearance Tracking Report</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Customer</th>
                            <th>BL No.</th>
                            <th>Container No.</th>
                            <th>GD Status</th>
                            <th>Release Order</th>
                            <th>DO Status</th>
                            <th style="text-align:right">DO Payment</th>
                            <th class="no-print">Action / Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($clearanceOrders as $co)
                            <tr>
                                <td><a class="link" href="{{ route('job-orders.show', $co) }}">{{ $co->order_no }}</a></td>
                                <td>{{ $co->customer->name ?? '-' }}</td>
                                <td>{{ $co->bl_no ?: '-' }}</td>
                                <td>{{ $co->container_no ?: '-' }}</td>
                                <td>{{ ucfirst($co->gd_status ?? 'pending') }}</td>
                                <td>{{ ucfirst($co->release_order_status ?? 'pending') }}</td>
                                <td>
                                    @if(($co->do_status ?? 'pending') === 'received')
                                        <span style="color:#059669;font-weight:700;">DO Received</span>
                                    @else
                                        <span style="color:#dc2626;font-weight:700;">DO Pending</span>
                                    @endif
                                </td>
                                <td class="text-end num">{{ pkr($co->do_payment_amount ?? 0) }}</td>
                                <td class="no-print" style="display:flex;gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.show', $co) }}">View</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.bill', $co) }}" target="_blank">Bill</a>
                                    <a class="btn btn-outline btn-sm" href="{{ route('job-orders.print', $co) }}" target="_blank">Invoice</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ TRANSPORT ============ --}}
    @if($tab === 'transport')
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'transport']) Transport Report</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Trip No.</th>
                            <th>Transport</th>
                            <th>Job Order</th>
                            <th>Route</th>
                            <th>Gate Out Date</th>
                            <th style="text-align:right">Fare</th>
                            <th style="text-align:right">Other Expense</th>
                            <th>Status</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($transportRows as $tr)
                            <tr>
                                <td>{{ $tr->trip_no }}</td>
                                <td>{{ $tr->transport_name ?: ($tr->vehicle->vehicle_no ?? '-') }}</td>
                                <td>@if($tr->jobOrder)<a class="link" href="{{ route('job-orders.show', $tr->jobOrder) }}">{{ $tr->jobOrder->order_no }}</a>@else - @endif</td>
                                <td>{{ $tr->from_location }} &rarr; {{ $tr->to_location }}</td>
                                <td>{{ fmt_date($tr->trip_date) }}</td>
                                <td class="text-end num">{{ pkr($tr->fare_amount) }}</td>
                                <td class="text-end num">{{ pkr($tr->other_expense) }}</td>
                                <td>{!! status_badge($tr->status) !!}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('transport.print', $tr) }}" target="_blank">Invoice</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="empty-row">Koi transport record nahi mila.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============ PORT CHARGES ============ --}}
    @if($tab === 'port')
        <div class="card">
            <div class="card-head"><div class="card-title">@include('partials.icon', ['name' => 'port']) Port Charges Report</div></div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Entry No.</th>
                            <th>Port</th>
                            <th>Type</th>
                            <th>Container No.</th>
                            <th>Job Order</th>
                            <th>Date</th>
                            <th style="text-align:right">Charges</th>
                            <th class="no-print">Invoice</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($portRows as $pr)
                            <tr>
                                <td>{{ $pr->entry_no }}</td>
                                <td>{{ $pr->port_name }}</td>
                                <td>{{ ucwords(str_replace('_', ' ', $pr->entry_type)) }}</td>
                                <td>{{ $pr->container_no }}</td>
                                <td>@if($pr->jobOrder)<a class="link" href="{{ route('job-orders.show', $pr->jobOrder) }}">{{ $pr->jobOrder->order_no }}</a>@else - @endif</td>
                                <td>{{ fmt_date($pr->entry_date) }}</td>
                                <td class="text-end num">{{ pkr($pr->charges) }}</td>
                                <td class="no-print"><a class="btn btn-outline btn-sm" href="{{ route('port.print', $pr) }}" target="_blank">Invoice</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="empty-row">Koi port entry nahi mili.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
