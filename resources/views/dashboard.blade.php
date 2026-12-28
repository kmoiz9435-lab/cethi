@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $companyName = setting('company_name', 'Sethi Brothers');
        $totalOrders = array_sum($statusCounts);

        $segmentColors = [
            'completed' => '#25b35a',
            'in_progress' => '#f7b21c',
            'pending' => '#3b8ef0',
            'cancelled' => '#e8483f',
        ];

        if ($totalOrders > 0) {
            $gap = 1.1;
            $activeKeys = array_values(array_filter(array_keys($segmentColors), fn ($k) => $statusCounts[$k] > 0));
            $stops = [];
            $acc = 0;
            foreach ($activeKeys as $i => $k) {
                $share = $statusCounts[$k] / $totalOrders * 100;
                $start = $acc;
                $end = $acc + $share;
                $acc = $end;
                if (count($activeKeys) === 1) {
                    $stops[] = "{$segmentColors[$k]} 0% 100%";
                    break;
                }
                if ($i === 0) {
                    $stops[] = '#ffffff 0% ' . $gap . '%';
                    $s = $gap + 0.05;
                    $e = max($s, $end - $gap / 2);
                    $stops[] = "{$segmentColors[$k]} {$s}% {$e}%";
                } elseif ($i === count($activeKeys) - 1) {
                    $s = $start + $gap / 2;
                    $e = max($s, $end - $gap);
                    $stops[] = "{$segmentColors[$k]} {$s}% {$e}%";
                    if ($acc < 100) {
                        $stops[] = '#ffffff ' . round($acc, 2) . '% 100%';
                    }
                } else {
                    $s = $start + $gap / 2;
                    $e = max($s, $end - $gap / 2);
                    $stops[] = "{$segmentColors[$k]} {$s}% {$e}%";
                }
            }
            $donutStyle = 'background: conic-gradient(' . implode(', ', $stops) . ');';
        } else {
            $donutStyle = 'background: conic-gradient(#e5e7eb 0% 100%);';
        }

        $statusMeta = [
            ['key' => 'completed', 'label' => 'Completed', 'color' => '#25b35a'],
            ['key' => 'in_progress', 'label' => 'In Progress', 'color' => '#f7b21c'],
            ['key' => 'pending', 'label' => 'Pending', 'color' => '#3b8ef0'],
            ['key' => 'cancelled', 'label' => 'Cancelled', 'color' => '#e8483f'],
        ];

        $actMeta = [
            'job_order' => ['job', 'ai-green'],
            'transport' => ['transport', 'ai-orange'],
            'port' => ['port', 'ai-blue'],
            'expense' => ['wallet', 'ai-gold'],
            'deposit' => ['deposits', 'ai-purple'],
            'customer' => ['customers', 'ai-green'],
            'payment' => ['money', 'ai-green'],
            'staff' => ['staff', 'ai-gold'],
            'investor' => ['investors', 'ai-navy'],
            'shipping_line' => ['lines', 'ai-blue'],
            'vehicle' => ['transport', 'ai-orange'],
            'settings' => ['settings', 'ai-navy'],
            'auth' => ['user', 'ai-navy'],
        ];
    @endphp

    {{-- Hero --}}
    <div class="hero">
        <div class="hero-inner">
            <h2>Welcome to <span>{{ $companyName }}</span></h2>
            <p class="hero-sub">Complete Business Management System</p>
            <div class="hero-line"></div>
            <svg class="hero-swoosh" viewBox="0 0 360 20" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="heroSwoosh" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0" stop-color="#c98a1a"/>
                        <stop offset=".4" stop-color="#f8d268"/>
                        <stop offset=".7" stop-color="#ffe89c"/>
                        <stop offset="1" stop-color="#d99a20"/>
                    </linearGradient>
                </defs>
                <path d="M4 15C70 3 170 2 250 8c36 2.6 68 3.4 106-2" fill="none" stroke="url(#heroSwoosh)" stroke-width="4" stroke-linecap="round"/>
                <path d="M20 18c64-10 156-11 234-5" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="1.2" stroke-linecap="round"/>
            </svg>
        </div>
    </div>

    {{-- KPI cards --}}
    @php
        $dashAccounts = \App\Models\Account::where('is_active', true)->get();
        $dashCash = (float) $dashAccounts->filter(fn ($a) => strtolower($a->type ?? '') === 'cash' || stripos($a->title ?? '', 'cash') !== false)->sum('opening_balance');
        $dashBank = (float) $dashAccounts->filter(fn ($a) => strtolower($a->type ?? '') === 'bank' || stripos($a->title ?? '', 'bank') !== false)->sum('opening_balance');
    @endphp
    <div class="kpi-grid">
        <a href="{{ route('accounts.index') }}" class="kpi-card" style="text-decoration:none;color:inherit;">
            <div class="kpi-icon bg-green">@include('partials.icon', ['name' => 'wallet'])</div>
            <div class="kpi-info">
                <div class="label">Cash Account</div>
                <div class="value-row">
                    <span class="value">{{ pkr($dashCash) }}</span>
                    <span class="delta neutral">View History →</span>
                </div>
            </div>
        </a>
        <a href="{{ route('accounts.index') }}" class="kpi-card" style="text-decoration:none;color:inherit;">
            <div class="kpi-icon bg-blue">@include('partials.icon', ['name' => 'chart'])</div>
            <div class="kpi-info">
                <div class="label">Bank Account</div>
                <div class="value-row">
                    <span class="value">{{ pkr($dashBank) }}</span>
                    <span class="delta neutral">View History →</span>
                </div>
            </div>
        </a>
        <div class="kpi-card">
            <div class="kpi-icon bg-blue">@include('partials.icon', ['name' => 'job'])</div>
            <div class="kpi-info">
                <div class="label">Total Job Orders</div>
                <div class="value-row">
                    <span class="value">{{ number_format($jobOrders) }}</span>
                    <span class="delta {{ $jobDelta < 0 ? 'neg' : ($jobDelta === 0 ? 'neutral' : '') }}">{{ $jobDelta > 0 ? '↑' : ($jobDelta < 0 ? '↓' : '•') }} {{ abs($jobDelta) }}% this month</span>
                </div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon bg-blue">@include('partials.icon', ['name' => 'customers'])</div>
            <div class="kpi-info">
                <div class="label">Total Customers</div>
                <div class="value-row">
                    <span class="value">{{ number_format($customers) }}</span>
                    <span class="delta {{ $customerDelta < 0 ? 'neg' : ($customerDelta === 0 ? 'neutral' : '') }}">{{ $customerDelta > 0 ? '↑' : ($customerDelta < 0 ? '↓' : '•') }} {{ abs($customerDelta) }}% this month</span>
                </div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon bg-green">@include('partials.icon', ['name' => 'transport'])</div>
            <div class="kpi-info">
                <div class="label">Total Transports</div>
                <div class="value-row">
                    <span class="value">{{ number_format($transports) }}</span>
                    <span class="delta {{ $transportDelta < 0 ? 'neg' : ($transportDelta === 0 ? 'neutral' : '') }}">{{ $transportDelta > 0 ? '↑' : ($transportDelta < 0 ? '↓' : '•') }} {{ abs($transportDelta) }}% this month</span>
                </div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon bg-orange">@include('partials.icon', ['name' => 'port'])</div>
            <div class="kpi-info">
                <div class="label">Total Port Entries</div>
                <div class="value-row">
                    <span class="value">{{ number_format($portEntries) }}</span>
                    <span class="delta {{ $portDelta < 0 ? 'neg' : ($portDelta === 0 ? 'neutral' : '') }}">{{ $portDelta > 0 ? '↑' : ($portDelta < 0 ? '↓' : '•') }} {{ abs($portDelta) }}% this month</span>
                </div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon bg-red">@include('partials.icon', ['name' => 'coins'])</div>
            <div class="kpi-info">
                <div class="label">Total Expenses</div>
                <div class="value small">{{ pkr($totalExpenses) }}</div>
                <div class="delta-block delta {{ $expenseDelta < 0 ? 'neg' : ($expenseDelta === 0 ? 'neutral' : '') }}">{{ $expenseDelta > 0 ? '↑' : ($expenseDelta < 0 ? '↓' : '•') }} {{ abs($expenseDelta) }}% this month</div>
            </div>
        </div>
        <div class="kpi-card">
            <div class="kpi-icon bg-purple">@include('partials.icon', ['name' => 'chart'])</div>
            <div class="kpi-info">
                <div class="label">Total Investment</div>
                <div class="value small">{{ pkr($investment) }}</div>
                <div class="delta-block delta neutral">Net investor capital</div>
            </div>
        </div>
    </div>

    <div class="dash-grid">
        {{-- Left column --}}
        <div class="dash-left">
            {{-- Quick actions --}}
            <div class="quick-grid">
                <a class="quick-card" href="{{ route('job-orders.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'job'])</div>
                    <b>Job Order</b>
                    <small>Create &amp; Manage Job Orders</small>
                </a>
                <a class="quick-card" href="{{ route('transport.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'transport'])</div>
                    <b>Transport</b>
                    <small>Manage Transports, Vehicles &amp; Trips</small>
                </a>
                <a class="quick-card" href="{{ route('port.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'port'])</div>
                    <b>Port</b>
                    <small>Handle Port Entries, Shipments &amp; Docs</small>
                </a>
                <a class="quick-card" href="{{ route('customers.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'customers'])</div>
                    <b>Customers</b>
                    <small>Customer Records &amp; Payments</small>
                </a>
                <a class="quick-card" href="{{ route('investors.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'investors'])</div>
                    <b>Investors</b>
                    <small>Investments &amp; Profit Tracking</small>
                </a>
                <a class="quick-card" href="{{ route('expenses.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'expenses'])</div>
                    <b>Expenses</b>
                    <small>Daily &amp; Project Expenses</small>
                </a>
                <a class="quick-card" href="{{ route('staff.index') }}">
                    <div class="quick-icon">@include('partials.solid-icon', ['name' => 'staff'])</div>
                    <b>Staff</b>
                    <small>Staff Salary &amp; Attendance</small>
                </a>
            </div>

            {{-- Recent job orders --}}
            <div class="card recent-card">
                <div class="card-head">
                    <div class="card-title"><span class="t-ic">@include('partials.icon', ['name' => 'job'])</span> Recent Job Orders</div>
                    @if(auth()->user()->canEdit())
                        <a href="{{ route('job-orders.create') }}" class="btn btn-primary btn-sm">@include('partials.icon', ['name' => 'plus']) New Job Order</a>
                    @endif
                </div>
                <div class="card-body p0">
                    <div class="table-wrap dash-table">
                        <table class="tbl">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Job Order No.</th>
                                <th>Customer</th>
                                <th>Description</th>
                                <th>Size</th>
                                <th class="text-center">Qty</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td class="muted">{{ $loop->iteration }}</td>
                                    <td><a class="link" href="{{ route('job-orders.show', $order) }}">{{ $order->order_no }}</a></td>
                                    <td>{{ $order->customer->name ?? '-' }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($order->description, 30) }}</td>
                                    <td class="nowrap">{{ $order->size }}</td>
                                    <td class="text-center">{{ $order->qty }}</td>
                                    <td>{!! status_badge($order->status) !!}</td>
                                    <td class="nowrap">{{ fmt_date($order->order_date) }}</td>
                                    <td>
                                        <div class="row-actions" style="justify-content:flex-end">
                                            <a class="btn btn-outline btn-icon btn-sm" href="{{ route('job-orders.show', $order) }}" title="View">@include('partials.icon', ['name' => 'eye'])</a>
                                            @if(auth()->user()->canEdit())
                                                <a class="btn btn-outline btn-icon btn-sm" href="{{ route('job-orders.edit', $order) }}" title="Edit">@include('partials.icon', ['name' => 'edit'])</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="empty-row">Abhi koi job order nahi. "New Job Order" se pehla order banayein.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Finance cards --}}
            <div class="finance-grid">
                <div class="finance-card fin-blue">
                    <div class="fi fi-blue">@include('partials.icon', ['name' => 'money-bag'])</div>
                    <div>
                        <div class="fl">Receivables</div>
                        <div class="fv">{{ pkr($receivables) }}</div>
                    </div>
                </div>
                <div class="finance-card fin-red">
                    <div class="fi fi-red">@include('partials.icon', ['name' => 'hand-coins'])</div>
                    <div>
                        <div class="fl">Payables</div>
                        <div class="fv">{{ pkr($payables) }}</div>
                    </div>
                </div>
                <div class="finance-card fin-green">
                    <div class="fi fi-green">@include('partials.icon', ['name' => 'chart'])</div>
                    <div>
                        <div class="fl">Net Balance</div>
                        <div class="fv {{ $netBalance < 0 ? 'v-red' : '' }}">{{ pkr($netBalance) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right column --}}
        <div class="dash-right">
            <div class="card status-card">
                <div class="card-head">
                    <div class="card-title"><span class="t-ic">@include('partials.icon', ['name' => 'job'])</span> Job Orders Status</div>
                </div>
                <div class="card-body">
                    <div class="donut-wrap">
                        <div class="donut" style="{{ $donutStyle }}">
                            <div class="donut-center">
                                <b>{{ $totalOrders }}</b>
                                <small>Total Orders</small>
                            </div>
                        </div>
                        <ul class="legend">
                            @foreach($statusMeta as $m)
                                @php $c = $statusCounts[$m['key']]; $pct = $totalOrders > 0 ? round($c / $totalOrders * 100) : 0; @endphp
                                <li>
                                    <span class="dot" style="background:{{ $m['color'] }}"></span>
                                    <span class="lg-name">{{ $m['label'] }}</span>
                                    <span class="lg-val">{{ $c }} <span>({{ $pct }}%)</span></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card activity-card">
                <div class="card-head">
                    <div class="card-title"><span class="t-ic">@include('partials.icon', ['name' => 'clock'])</span> Recent Activities</div>
                    <a href="{{ route('reports') }}" class="card-link">View All @include('partials.icon', ['name' => 'arrow-right'])</a>
                </div>
                <div class="card-body">
                    <div class="activity-list">
                        @forelse($activities->take(4) as $act)
                            @php
                                $meta = $actMeta[$act->type] ?? ['activity', 'ai-navy'];
                                $iconName = $meta[0];
                                if ($act->type === 'job_order' && \Illuminate\Support\Str::contains(strtolower($act->description), 'complet')) {
                                    $iconName = 'check';
                                }
                            @endphp
                            <div class="activity-item">
                                <div class="activity-ic {{ $meta[1] }}">@include('partials.icon', ['name' => $iconName])</div>
                                <div>
                                    <p>{{ $act->description }}</p>
                                    <small>{{ $act->created_at ? $act->created_at->format('d M Y, h:i A') : '' }}@if($act->user) · {{ $act->user->name }}@endif</small>
                                </div>
                            </div>
                        @empty
                            <p class="muted small">Abhi koi activity record nahi hui.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="card deposits-card">
                <div class="card-head">
                    <div class="card-title"><span class="t-ic t-ic-purple">@include('partials.icon', ['name' => 'deposits'])</span> Security Deposits</div>
                    @if(auth()->user()->canEdit())
                        <a href="{{ route('deposits.create') }}" class="card-link">+ New Deposit</a>
                    @endif
                </div>
                <div class="card-body">
                    <div class="dep-outstanding">
                        <div>
                            <div class="dep-label">Outstanding (wapas aana hai)</div>
                            <div class="dep-value">{{ pkr($depositTotals['outstanding']) }}</div>
                            <div class="dep-sub">{{ $depositTotals['pending_count'] }} container(s) ka deposit pending / partial hai</div>
                        </div>
                        <a href="{{ route('deposits.index') }}" class="btn btn-outline btn-sm">Deposits Dekhein</a>
                    </div>
                    <div class="dep-stats">
                        <div>
                            <span>Total Deposited</span>
                            <b>{{ pkr($depositTotals['deposited']) }}</b>
                        </div>
                        <div>
                            <span>Refunded</span>
                            <b class="v-green">{{ pkr($depositTotals['refunded']) }}</b>
                        </div>
                        <div>
                            <span>Deducted by Lines</span>
                            <b class="v-red">{{ pkr($depositTotals['deducted']) }}</b>
                        </div>
                        <div>
                            <span>Total Containers</span>
                            <b>{{ $depositTotals['total_count'] }}</b>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card" style="margin-top:16px;">
        <div class="card-head">
            <div class="card-title">@include('partials.icon', ['name' => 'reports']) One-Click Reports &amp; Ledgers</div>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">
                <a href="{{ route('reports', ['tab' => 'activity']) }}" class="btn btn-outline" style="justify-content:flex-start;">All-in-One Activity</a>
                <a href="{{ route('reports', ['tab' => 'sheet']) }}" class="btn btn-outline" style="justify-content:flex-start;">Tracking Sheet (Excel)</a>
                <a href="{{ route('reports', ['tab' => 'loading']) }}" class="btn btn-outline" style="justify-content:flex-start;">Loading Report (PDF)</a>
                <a href="{{ route('reports', ['tab' => 'gate_out']) }}" class="btn btn-outline" style="justify-content:flex-start;">Gate Out &amp; Pending</a>
                <a href="{{ route('reports', ['tab' => 'clearance']) }}" class="btn btn-outline" style="justify-content:flex-start;">DO &amp; Clearance</a>
                <a href="{{ route('reports', ['tab' => 'insurance']) }}" class="btn btn-outline" style="justify-content:flex-start;">Insurance Ledger</a>
                <a href="{{ route('reports', ['tab' => 'transport']) }}" class="btn btn-outline" style="justify-content:flex-start;">Transport Ledger</a>
                <a href="{{ route('reports', ['tab' => 'port']) }}" class="btn btn-outline" style="justify-content:flex-start;">Port Charges</a>
                <a href="{{ route('reports', ['tab' => 'customers']) }}" class="btn btn-outline" style="justify-content:flex-start;">Customer Ledger</a>
                <a href="{{ route('reports', ['tab' => 'deposits']) }}" class="btn btn-outline" style="justify-content:flex-start;">Security Deposits</a>
                <a href="{{ route('staff.portal') }}" class="btn btn-outline" style="justify-content:flex-start;">Staff Portal &amp; Ledger</a>
            </div>
        </div>
    </div>
@endsection
