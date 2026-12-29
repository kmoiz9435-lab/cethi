<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ setting('company_name', 'Sethi Brothers') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=4">
    <style>
        .app-shell { display: block !important; min-height: 100vh; background: #f3f6f9; padding-left: 0 !important; }
        .main-wrap, .main { margin-left: 0 !important; padding-left: 0 !important; width: 100% !important; max-width: 100% !important; }
        .top-header {
            background: linear-gradient(90deg, #0b5e55 0%, #0f766e 100%);
            color: #fff;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .top-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #fff; }
        .top-brand h1 { font-size: 1.15rem; font-weight: 700; margin: 0; color: #fff; }
        .top-brand-sub { font-size: 0.72rem; background: rgba(255,255,255,0.16); padding: 2px 8px; border-radius: 999px; color: #e6fffa; }
        .top-header-right { display: flex; align-items: center; gap: 12px; }
        .top-header-right .icon-btn, .top-header-right .user-chip { color: #fff; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.2); border-radius: 999px; }
        .top-nav {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 8px 24px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            position: relative;
        }
        .top-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            color: #334155;
            text-decoration: none;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
        }
        .top-nav-link:hover { background: #f1f5f9; color: #0f766e; }
        .top-nav-link.active { background: #0f766e; color: #fff; }
        .top-nav-link svg { width: 16px; height: 16px; flex-shrink: 0; }
        .nav-dropdown { position: relative; }
        .nav-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 16px);
            left: 0;
            min-width: 280px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14);
            z-index: 1000;
        }
        .nav-dropdown-menu::before {
            content: '';
            position: absolute;
            top: -18px;
            left: 0;
            right: 0;
            height: 18px;
        }
        .nav-dropdown:hover .nav-dropdown-menu,
        .nav-dropdown.open .nav-dropdown-menu { display: block; }
        .nav-dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 7px;
            font-size: 0.875rem;
            color: #334155;
            text-decoration: none;
        }
        .nav-dropdown-item:hover { background: #f1f5f9; color: #0f766e; }
        .nav-dropdown-item.active { background: #ecfdf5; color: #0f766e; font-weight: 600; }
        .nav-dropdown-item svg { width: 16px; height: 16px; }
        .topbar { display: none !important; }
        .content { padding: 20px 24px !important; max-width: 100% !important; width: 100% !important; margin: 0 !important; box-sizing: border-box; }
        @media (max-width: 768px) {
            html, body, .app-shell, .main, .content { max-width: 100vw !important; overflow-x: hidden !important; }
            .top-header { padding: 8px 12px; gap: 8px; }
            .top-brand h1 { font-size: 0.98rem; white-space: nowrap; }
            .top-brand-sub { display: none; }
            .top-header-right { gap: 6px; }
            .top-header-right .icon-btn { width: 32px !important; height: 32px !important; }
            .top-header-right .user-chip { padding: 5px 10px !important; font-size: 0.78rem !important; max-width: 135px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .user-role-text { display: none; }
            .top-nav { padding: 8px 10px; gap: 4px; flex-wrap: wrap; }
            .top-nav-link { padding: 6px 10px; font-size: 0.8rem; gap: 5px; }
            .nav-dropdown-menu { min-width: 220px; max-width: calc(100vw - 24px); max-height: 70vh; overflow-y: auto; top: calc(100% + 6px); padding: 8px; }
            .nav-dropdown-menu::before { top: -8px; height: 8px; }
            .content { padding: 12px !important; }
            .page-head { flex-direction: column; align-items: stretch !important; gap: 10px; margin-bottom: 12px; }
            .page-head h2 { font-size: 1.2rem; }
            .head-actions { display: flex; flex-wrap: wrap; gap: 6px; width: 100%; }
            .head-actions .btn { flex: 1 1 auto; justify-content: center; font-size: 0.8rem; padding: 7px 10px; }
            .stat-row { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; margin-bottom: 12px !important; }
            .stat { padding: 10px 12px !important; min-width: 0 !important; }
            .stat .label { font-size: 0.68rem !important; }
            .stat .value { font-size: 1.05rem !important; word-break: break-word; }
            .card-head { flex-direction: column; align-items: stretch !important; gap: 8px; padding: 12px !important; }
            .card-body { padding: 12px !important; }
            .card-body.p0 { padding: 0 !important; }
            .filter-bar { flex-direction: column; align-items: stretch !important; gap: 8px !important; width: 100%; }
            .filter-bar .field, .filter-bar select, .filter-bar input, .filter-bar .btn { width: 100% !important; min-width: 0 !important; }
            .table-wrap { width: 100% !important; max-width: 100% !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
            .tabs { display: flex !important; flex-wrap: nowrap !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch; gap: 6px !important; padding-bottom: 6px; }
            .tabs .tab { flex: 0 0 auto; white-space: nowrap; font-size: 0.8rem; padding: 6px 10px; }
            .form-grid, .form-grid.cols-3, .form-grid.cols-4, .two-col, .dl { grid-template-columns: 1fr !important; }
            .form-grid .col-2, .form-grid .col-3, .form-grid .full, .dl-item.full { grid-column: 1 / -1 !important; }
            .select2-container { width: 100% !important; max-width: 100% !important; min-width: 0 !important; }
            .tv-row { grid-template-columns: 1fr !important; }
            .form-actions { flex-direction: column !important; align-items: stretch !important; gap: 8px; }
            .form-actions > div { width: 100%; display: flex; gap: 8px; }
            .form-actions .btn { flex: 1; justify-content: center; }
        }
        @media print {
            .top-header, .top-nav, .topbar, .sidebar, .head-actions, .filter-bar, .row-actions,
            .form-actions, .stage-tab, .no-print, .alert, .nav-dropdown, .icon-btn, .user-chip,
            .card-head form, .search-box, .hamburger, nav[role="navigation"] { display: none !important; }
            .app-shell { background: #fff !important; }
            .content { padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; break-inside: avoid; }
            .table-wrap { overflow: visible !important; }
            a { color: inherit !important; text-decoration: none !important; }
            .badge { border: 1px solid #cbd5e1; }
            .stat-row { break-inside: avoid; }
            .two-col { display: block !important; }
            .two-col > * { margin-bottom: 12px; }
        }
    </style>
</head>
<body>
@php
    $user = auth()->user();
    $pendingDeposits = \App\Models\SecurityDeposit::whereIn('status', ['pending', 'partial'])->count();
    $pendingOrders = \App\Models\JobOrder::where('status', 'pending')->count();
    $pendingDo = \App\Models\JobOrder::where('do_status', 'pending')->count();
    $dueDeposits = \App\Models\SecurityDeposit::with('shippingLine')
        ->where('status', '!=', 'refunded')
        ->where(function ($q) {
            $q->whereNull('paid_by')->orWhere('paid_by', '!=', 'investor');
        })
        ->whereNotNull('empty_return_date')
        ->whereDate('empty_return_date', '<=', now()->addDay()->toDateString())
        ->orderBy('empty_return_date')
        ->limit(10)
        ->get();
    $notifCount = $pendingDeposits + $pendingOrders + $pendingDo + $dueDeposits->count();
    $companyName = setting('company_name', 'Sethi Brothers');
@endphp

<div class="app-shell">
    <header class="top-header">
        <a href="{{ route('dashboard') }}" class="top-brand">
            <h1>{{ $companyName }}</h1>
            <span class="top-brand-sub">Business Management</span>
        </a>
        <div class="top-header-right">
            <button type="button" class="icon-btn" title="Print / PDF" onclick="window.print()" style="width:36px;height:36px;padding:0;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;">
                @include('partials.icon', ['name' => 'print'])
            </button>
            <a href="{{ route('job-orders.index', ['status' => 'pending']) }}" class="icon-btn" title="Pending Orders: {{ $pendingOrders }} | Pending DO: {{ $pendingDo }} | Pending Deposits: {{ $pendingDeposits }}" style="width:36px;height:36px;padding:0;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;position:relative;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                @if($notifCount > 0)<span style="position:absolute;top:-4px;right:-4px;font-size:0.7rem;font-weight:700;background:#ef4444;color:#fff;min-width:18px;height:18px;padding:0 5px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #0f766e;">{{ $notifCount }}</span>@endif
            </a>
            <div class="nav-dropdown">
                <button type="button" class="user-chip" style="padding:6px 14px;display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-size:0.875rem;font-weight:600;">
                    <span>{{ $user->name }} <span class="user-role-text">({{ ucfirst($user->role) }})</span></span> &#9662;
                </button>
                <div class="nav-dropdown-menu" style="left:auto;right:0;min-width:240px;">
                    <div style="padding:8px 12px 10px;border-bottom:1px solid #e2e8f0;margin-bottom:6px;">
                        <div style="font-weight:700;color:#0f172a;font-size:0.9rem;">{{ $user->name }}</div>
                        <div style="font-size:0.78rem;color:#64748b;">{{ $user->email }}</div>
                    </div>
                    @if($user->isAdmin())
                        <a class="nav-dropdown-item {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">@include('partials.icon', ['name' => 'settings']) System Settings</a>
                    @endif
                    <a class="nav-dropdown-item {{ request()->routeIs('password.*') ? 'active' : '' }}" href="{{ route('password.form') }}">@include('partials.icon', ['name' => 'staff']) Profile Settings</a>
                    <div style="border-top:1px solid #e2e8f0;margin:6px 0;"></div>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="nav-dropdown-item" style="width:100%;border:none;background:transparent;cursor:pointer;color:#dc2626;font-weight:600;">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <nav class="top-nav">
        <a class="top-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">@include('partials.icon', ['name' => 'dashboard']) Dashboard</a>

        <a class="top-nav-link {{ request()->routeIs('job-orders.*') ? 'active' : '' }}" href="{{ route('job-orders.index') }}">
            @include('partials.icon', ['name' => 'job']) Job Orders
        </a>

        <a class="top-nav-link {{ request()->routeIs('empty-returns.*') ? 'active' : '' }}" href="{{ route('empty-returns.index') }}">
            @include('partials.icon', ['name' => 'transport']) Empty Returns
        </a>

        <div class="nav-dropdown">
            <button type="button" class="top-nav-link {{ request()->routeIs('transport.*', 'vehicles.*', 'shipping-lines.*', 'insurance-companies.*', 'customers.*', 'investors.*', 'staff.*') ? 'active' : '' }}">
                @include('partials.icon', ['name' => 'customers']) Parties &amp; Staff &#9662;
            </button>
            <div class="nav-dropdown-menu">
                <a class="nav-dropdown-item {{ request()->routeIs('transport.*', 'vehicles.*') ? 'active' : '' }}" href="{{ route('transport.index') }}">@include('partials.icon', ['name' => 'transport']) Transport</a>
                <a class="nav-dropdown-item {{ request()->routeIs('shipping-lines.*') ? 'active' : '' }}" href="{{ route('shipping-lines.index') }}">@include('partials.icon', ['name' => 'lines']) Shipping Lines</a>
                <a class="nav-dropdown-item {{ request()->routeIs('insurance-companies.*') ? 'active' : '' }}" href="{{ route('insurance-companies.index') }}">@include('partials.icon', ['name' => 'deposits']) Insurance Companies</a>
                <a class="nav-dropdown-item {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}">@include('partials.icon', ['name' => 'customers']) Customers</a>
                <a class="nav-dropdown-item {{ request()->routeIs('investors.*') ? 'active' : '' }}" href="{{ route('investors.index') }}">@include('partials.icon', ['name' => 'investors']) Investors</a>
                <a class="nav-dropdown-item {{ request()->routeIs('staff.*') && !request()->routeIs('staff.portal') ? 'active' : '' }}" href="{{ route('staff.index') }}">@include('partials.icon', ['name' => 'staff']) Staff</a>
                <a class="nav-dropdown-item {{ request()->routeIs('staff.portal') ? 'active' : '' }}" href="{{ route('staff.portal') }}">@include('partials.icon', ['name' => 'wallet']) Staff Portal</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button type="button" class="top-nav-link {{ request()->routeIs('vouchers.*', 'accounts.*', 'expense-categories.*', 'cheques.*') ? 'active' : '' }}">
                @include('partials.icon', ['name' => 'money']) Vouchers &#9662;
            </button>
            <div class="nav-dropdown-menu">
                <a class="nav-dropdown-item {{ request()->routeIs('vouchers.create') ? 'active' : '' }}" href="{{ route('vouchers.create') }}">@include('partials.icon', ['name' => 'plus']) Create Voucher</a>
                <a class="nav-dropdown-item {{ request()->routeIs('vouchers.index') && !request('type') ? 'active' : '' }}" href="{{ route('vouchers.index') }}">@include('partials.icon', ['name' => 'money']) All Vouchers</a>
                <a class="nav-dropdown-item {{ request()->routeIs('accounts.*') ? 'active' : '' }}" href="{{ route('accounts.index') }}">@include('partials.icon', ['name' => 'chart']) Char Of Accounts</a>
                <a class="nav-dropdown-item {{ request()->routeIs('expenses.*') && !request('category') ? 'active' : '' }}" href="{{ route('expenses.index') }}">@include('partials.icon', ['name' => 'expenses']) Expense Voucher</a>
                <a class="nav-dropdown-item {{ request()->routeIs('expense-categories.*') ? 'active' : '' }}" href="{{ route('expense-categories.index') }}">@include('partials.icon', ['name' => 'coins']) Expense Categories</a>
                <a class="nav-dropdown-item {{ request()->routeIs('vouchers.index') && request('type') === 'receipt' ? 'active' : '' }}" href="{{ route('vouchers.index', ['type' => 'receipt']) }}">@include('partials.icon', ['name' => 'wallet-in']) Receipts Voucher</a>
                <a class="nav-dropdown-item {{ request()->routeIs('cheques.*') ? 'active' : '' }}" href="{{ route('cheques.index') }}">@include('partials.icon', ['name' => 'wallet']) Cheque Management</a>
                <a class="nav-dropdown-item {{ request()->routeIs('vouchers.index') && request('type') === 'journal' ? 'active' : '' }}" href="{{ route('vouchers.index', ['type' => 'journal']) }}">@include('partials.icon', ['name' => 'activity']) Journal Voucher</a>
                <a class="nav-dropdown-item {{ request()->routeIs('vouchers.index') && request('type') === 'payment' ? 'active' : '' }}" href="{{ route('vouchers.index', ['type' => 'payment']) }}">@include('partials.icon', ['name' => 'wallet-out']) Payment Voucher</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <a class="top-nav-link {{ request()->routeIs('ledgers') ? 'active' : '' }}" href="{{ route('ledgers') }}">
                @include('partials.icon', ['name' => 'chart']) Ledgers &#9662;
            </a>
            <div class="nav-dropdown-menu">
                <a class="nav-dropdown-item {{ request()->routeIs('ledgers') && request('tab', 'transport') === 'transport' ? 'active' : '' }}" href="{{ route('ledgers', ['tab' => 'transport']) }}">Transport Ledger</a>
                <a class="nav-dropdown-item {{ request()->routeIs('ledgers') && request('tab') === 'investors' ? 'active' : '' }}" href="{{ route('ledgers', ['tab' => 'investors']) }}">Investor Ledger</a>
                <a class="nav-dropdown-item {{ request()->routeIs('ledgers') && request('tab') === 'insurance' ? 'active' : '' }}" href="{{ route('ledgers', ['tab' => 'insurance']) }}">Insurance Ledger</a>
                <a class="nav-dropdown-item {{ request()->routeIs('ledgers') && request('tab') === 'customers' ? 'active' : '' }}" href="{{ route('ledgers', ['tab' => 'customers']) }}">Customer Ledger</a>
                <a class="nav-dropdown-item {{ request()->routeIs('ledgers') && request('tab') === 'shipping_lines' ? 'active' : '' }}" href="{{ route('ledgers', ['tab' => 'shipping_lines']) }}">Shipping Lines Ledger</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <a class="top-nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
                @include('partials.icon', ['name' => 'reports']) Reports &#9662;
            </a>
            <div class="nav-dropdown-menu">
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'activity' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'activity']) }}">All-in-One Activity</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'sheet' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'sheet']) }}">Tracking Sheet</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'loading' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'loading']) }}">Loading Report</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'gate_out' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'gate_out']) }}">Gate Out &amp; Pending</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'custom_expenses' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'custom_expenses']) }}">Custom Expenses (A/O, P/A, D/C)</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab', 'deposits') === 'deposits' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'deposits']) }}">Security Deposits</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'jobs' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'jobs']) }}">Job Order Profit / Loss</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'expenses' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'expenses']) }}">Expenses</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'staff_payments' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'staff_payments']) }}">Staff Payments</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'clearance' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'clearance']) }}">DO &amp; Clearance</a>
                <a class="nav-dropdown-item {{ request()->routeIs('reports') && request('tab') === 'port' ? 'active' : '' }}" href="{{ route('reports', ['tab' => 'port']) }}">Port Charges</a>
            </div>
        </div>
    </nav>

    <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.nav-dropdown > button');
            document.querySelectorAll('.nav-dropdown').forEach(d => {
                if (btn && d.contains(btn)) {
                    d.classList.toggle('open');
                } else {
                    d.classList.remove('open');
                }
            });
        });
    </script>

    <div class="main">
        <header class="topbar">
            <button class="hamburger" id="sidebarToggle" type="button" aria-label="Menu">
                @include('partials.icon', ['name' => 'menu'])
            </button>

            <form class="search-box" action="{{ route('search') }}" method="GET" role="search">
                @include('partials.icon', ['name' => 'search'])
                <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Search here..." autocomplete="off">
            </form>

            <div class="topbar-right">
                <div class="dropdown">
                    <button class="icon-btn" type="button" data-dropdown-toggle aria-label="Notifications">
                        @include('partials.icon', ['name' => 'bell'])
                        @if($notifCount > 0)
                            <span class="bell-badge">{{ $notifCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu wide">
                        <div class="dropdown-head">Notifications</div>
                        @foreach($dueDeposits as $dep)
                            <a class="dropdown-note" href="{{ route('deposits.show', $dep) }}">
                                <span class="dot" style="background:#f59e0b"></span>
                                <div>
                                    <strong>{{ $dep->deposit_no }}</strong> ({{ $dep->shippingLine->name ?? 'Shipline' }})<br>
                                    <small class="muted">{{ pkr($dep->outstanding()) }} uthane hain &middot; {{ fmt_date($dep->empty_return_date) }}</small>
                                </div>
                            </a>
                        @endforeach
                        @if($pendingDeposits > 0)
                            <a class="dropdown-note" href="{{ route('deposits.index', ['status' => 'pending']) }}">
                                <span class="dot"></span>
                                <span><b>{{ $pendingDeposits }}</b> security deposit(s) abhi wapas nahi aaye</span>
                            </a>
                        @endif
                        @if($pendingOrders > 0)
                            <a class="dropdown-note" href="{{ route('job-orders.index', ['status' => 'pending']) }}">
                                <span class="dot" style="background:#3b82f6"></span>
                                <span><b>{{ $pendingOrders }}</b> job order(s) pending hain</span>
                            </a>
                        @endif
                        @if($notifCount === 0)
                            <div class="dropdown-note"><span class="dot" style="background:#22c55e"></span> Koi pending notification nahi hai</div>
                        @endif
                    </div>
                </div>

                <span class="topbar-sep" aria-hidden="true"></span>

                <div class="dropdown">
                    <button class="user-btn" type="button" data-dropdown-toggle>
                        <span class="avatar">@include('partials.icon', ['name' => 'user'])</span>
                        <span class="user-meta">
                            <b>{{ $user->name }}</b>
                            <small>{{ $user->roleLabel() }}</small>
                        </span>
                        <span class="user-caret">@include('partials.icon', ['name' => 'chevron-down'])</span>
                    </button>
                    <div class="dropdown-menu">
                        <div class="dropdown-head">{{ $user->email }}</div>
                        <a class="dropdown-item" href="{{ route('password.form') }}">
                            @include('partials.icon', ['name' => 'key']) Change Password
                        </a>
                        @if($user->isAdmin())
                            <a class="dropdown-item" href="{{ route('settings.index') }}">
                                @include('partials.icon', ['name' => 'settings']) Settings
                            </a>
                        @endif
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit">
                                @include('partials.icon', ['name' => 'logout']) Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    <span>
                        @foreach($errors->all() as $error)
                            {{ $error }}@if(! $loop->last)<br>@endif
                        @endforeach
                    </span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<style>
    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
</style>
<script>
    (function () {
        function formatWithCommas(val) {
            if (val === '' || val === null || val === undefined) return '';
            let clean = String(val).replace(/[^0-9.]/g, '');
            const parts = clean.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            if (parts.length > 2) return parts[0] + '.' + parts.slice(1).join('');
            return parts.join('.');
        }

        function initNumericInputs() {
            document.querySelectorAll('form input[type="number"]').forEach(function (el) {
                if (el.dataset.noComma !== undefined) return;
                const name = (el.getAttribute('name') || '').toLowerCase();
                if (name.includes('percent') || name.includes('pct') || name.includes('day') || name === 'qty' || name === 'quantity') return;
                el.setAttribute('type', 'text');
                el.setAttribute('inputmode', 'decimal');
                el.dataset.commaNum = '1';
                if (el.value !== '') el.value = formatWithCommas(el.value);
                el.addEventListener('input', function () {
                    const start = el.selectionStart || 0;
                    const beforeLen = el.value.length;
                    el.value = formatWithCommas(el.value);
                    const diff = el.value.length - beforeLen;
                    try { el.setSelectionRange(start + diff, start + diff); } catch (e) {}
                });
            });
        }

        document.addEventListener('DOMContentLoaded', initNumericInputs);
        document.addEventListener('submit', function (e) {
            if (!e.target || e.target.tagName !== 'FORM') return;
            e.target.querySelectorAll('input[data-comma-num="1"]').forEach(function (el) {
                el.value = el.value.replace(/,/g, '');
            });
        }, true);
    })();
</script>
<style>
    .ajax-search-wrap { position: relative; display: inline-block; }
    .ajax-search-popup {
        position: absolute; top: calc(100% + 4px); left: 0; min-width: 320px; max-width: 520px;
        max-height: 280px; overflow-y: auto; background: #fff; border: 1px solid #cbd5e1;
        border-radius: 10px; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.16); z-index: 9998; display: none;
    }
    .ajax-search-item {
        display: block; padding: 8px 12px; font-size: 12.5px; color: #0f172a;
        border-bottom: 1px solid #f1f5f9; text-decoration: none; cursor: pointer;
    }
    .ajax-search-item:last-child { border-bottom: none; }
    .ajax-search-item:hover { background: #f8fafc; }
    mark.ajax-hl { background: #fef08a; color: #111827; padding: 0 2px; border-radius: 3px; font-weight: 700; }
    tr.ajax-row-hl td { background: #fef9c3 !important; }
</style>
<script>
    (function () {
        function escHtml(s) {
            return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        }
        function escReg(s) {
            return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }
        function highlightText(text, q) {
            if (!q) return escHtml(text);
            return escHtml(text).replace(new RegExp('(' + escReg(escHtml(q)) + ')', 'ig'), '<mark class="ajax-hl">$1</mark>');
        }
        function clearTableHighlights() {
            document.querySelectorAll('table tbody tr.ajax-row-hl').forEach(tr => tr.classList.remove('ajax-row-hl'));
        }
        function applyTableHighlights(q) {
            clearTableHighlights();
            if (!q) return;
            const lq = q.toLowerCase();
            document.querySelectorAll('table tbody tr').forEach(tr => {
                if (tr.classList.contains('empty-row') || tr.querySelector('.empty-row')) return;
                if (tr.innerText.toLowerCase().includes(lq)) {
                    tr.classList.add('ajax-row-hl');
                }
            });
        }

        function initAjaxSearch() {
            document.querySelectorAll('form input[name="q"]').forEach(function (inp) {
                if (inp.dataset.ajaxSearchInit) return;
                const form = inp.closest('form');
                if (!form || (form.getAttribute('method') || 'GET').toUpperCase() !== 'GET') return;
                inp.dataset.ajaxSearchInit = '1';

                const wrap = document.createElement('span');
                wrap.className = 'ajax-search-wrap';
                inp.parentNode.insertBefore(wrap, inp);
                wrap.appendChild(inp);

                const popup = document.createElement('div');
                popup.className = 'ajax-search-popup';
                wrap.appendChild(popup);

                let timer = null;
                let ctrl = null;

                inp.addEventListener('input', function () {
                    const q = inp.value.trim();
                    applyTableHighlights(q);
                    clearTimeout(timer);
                    if (ctrl) ctrl.abort();
                    if (q.length < 1) {
                        popup.style.display = 'none';
                        popup.innerHTML = '';
                        return;
                    }
                    timer = setTimeout(function () {
                        const action = form.getAttribute('action') || window.location.pathname;
                        const params = new URLSearchParams(new FormData(form));
                        const url = action + (action.includes('?') ? '&' : '?') + params.toString();
                        ctrl = new AbortController();
                        fetch(url, { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(r => r.text())
                            .then(html => {
                                const doc = new DOMParser().parseFromString(html, 'text/html');
                                const rows = Array.from(doc.querySelectorAll('table tbody tr')).filter(tr => !tr.querySelector('.empty-row'));
                                if (!rows.length) {
                                    popup.innerHTML = '<div class="ajax-search-item" style="color:#64748b;">Koi result nahi mila.</div>';
                                    popup.style.display = 'block';
                                    return;
                                }
                                popup.innerHTML = rows.slice(0, 12).map(tr => {
                                    const link = tr.querySelector('a[href]');
                                    const href = link ? link.getAttribute('href') : '';
                                    const label = tr.innerText.replace(/\s+/g, ' ').trim().slice(0, 110);
                                    const highlighted = highlightText(label, q);
                                    if (href) {
                                        return '<a class="ajax-search-item" href="' + escHtml(href) + '">' + highlighted + '</a>';
                                    }
                                    return '<div class="ajax-search-item" onclick="this.closest(\'.ajax-search-wrap\').querySelector(\'input\').form.submit()">' + highlighted + '</div>';
                                }).join('');
                                popup.style.display = 'block';
                            })
                            .catch(() => {});
                    }, 250);
                });

                inp.addEventListener('focus', function () {
                    if (popup.innerHTML.trim() !== '' && inp.value.trim() !== '') popup.style.display = 'block';
                });
                document.addEventListener('click', function (e) {
                    if (!wrap.contains(e.target)) popup.style.display = 'none';
                });
            });

            const initialQ = new URLSearchParams(window.location.search).get('q');
            if (initialQ) applyTableHighlights(initialQ.trim());
        }

        document.addEventListener('DOMContentLoaded', initAjaxSearch);
    })();
</script>
<script src="{{ asset('assets/js/app.js') }}?v=3"></script>
@stack('scripts')
</body>
</html>
